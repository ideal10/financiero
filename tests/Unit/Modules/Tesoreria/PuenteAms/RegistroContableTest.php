<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use App\Http\AmsAnswer;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Closure;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PuenteAms\AsientoContable;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;
use mysqli;
use mysqli_sql_exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/**
 * Which messages of AMS book or reverse a document, and what the registry
 * and the one it had before keep of them.
 */
final class RegistroContableTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    private const string ROWS = 'SELECT ciclo, referencia, reversado_en IS NOT NULL FROM ams_registro_contable ORDER BY tipo_documento, documento, ciclo';

    private const string PREVIOUS = 'SELECT id_recibos, booking_cycle, reversed_at IS NOT NULL FROM ams_electronic_payment_vouchers';

    public function test_the_cycle_defaults_when_ams_sends_none(): void
    {
        $this->assertSame(0, DocumentoContable::cycle([], 0));
        $this->assertSame(3, DocumentoContable::cycle(['booking_cycle' => 3], 0));
        $this->assertSame(3, DocumentoContable::cycle(['booking_cycle' => '3']));
    }

    public function test_a_cycle_without_a_default_is_required(): void
    {
        $this->expectExceptionObject(new InvalidPayloadException('Falta el campo booking_cycle'));

        DocumentoContable::cycle([]);
    }

    #[DataProvider('invalidCycles')]
    public function test_a_cycle_that_is_not_a_non_negative_integer_is_refused(mixed $cycle): void
    {
        $this->expectExceptionObject(new InvalidPayloadException('booking_cycle debe ser un entero no negativo'));

        DocumentoContable::cycle(['booking_cycle' => $cycle], 0);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidCycles(): array
    {
        return ['negative' => [-1], 'decimal' => [1.5], 'text' => ['one'], 'blank' => [''], 'boolean' => [true], 'list' => [[1]]];
    }

    /**
     * @param  array{string, string, int}  $expected
     */
    #[DataProvider('postingKeys')]
    public function test_an_ica_posting_key_names_its_document_and_cycle(string $key, array $expected): void
    {
        $document = DocumentoContable::icaPosting($key);

        $this->assertSame($expected, [$document->type, $document->id, $document->cycle]);
    }

    /**
     * @return array<string, array{string, array{string, string, int}}>
     */
    public static function postingKeys(): array
    {
        return [
            'booking' => ['declaration:01J:voucher:2', ['declaration', '01J', 2]],
            'its reversal' => ['declaration:01J:voucher_reversal:2', ['declaration', '01J', 2]],
            'payment slip' => ['payment_slip:01J:voucher:0', ['payment_slip', '01J', 0]],
            'another key' => ['something else', ['ica_tax_posting', 'something else', 0]],
        ];
    }

    public function test_a_document_is_booked_once_in_both_registries(): void
    {
        $con = $this->database();

        $this->assertBooked(false, 7, $this->book($con, 0, 7));
        $this->assertBooked(true, 7, $this->book($con, 0, 8));

        $this->assertSame(
            [['electronic_payment', 'P1', '0', 'key-0', '{"id_recibos":7}', '1500.50', '2026-12-30', null, null]],
            $this->rows($con, 'SELECT tipo_documento, documento, ciclo, llave, referencia, valor, fecha, reversado_en, llave_reversion FROM ams_registro_contable'),
        );
        $this->assertSame([['7', '0', '0']], $this->rows($con, self::PREVIOUS));
    }

    public function test_another_content_under_the_same_key_is_refused_and_another_person_is_not_another_content(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7, ['amount' => '100', 'user_document' => '1']);

        $this->assertBooked(true, 7, $this->book($con, 0, 8, ['user_document' => '2', 'amount' => '100']));
        $this->assertRefused(AmsAnswer::IDEMPOTENCY_CONFLICT, fn (): AmsAnswer => $this->book($con, 0, 8, ['amount' => '200']));

        $withoutKey = new RegistroContable($con, new AmsRequest(['amount' => '200']));
        $this->assertBooked(true, 7, $withoutKey->book($this->payment(0), $this->neverPrepared(...)));

        $con->query('UPDATE ams_registro_contable SET llave = NULL, huella = NULL');
        $this->assertBooked(true, 7, $this->book($con, 0, 8, ['amount' => '200']), 'An adopted booking has no content to compare.');
    }

    public function test_only_a_higher_cycle_books_a_reversed_document_again(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);

        $this->assertSame(['already_reversed' => false, 'id_recibos' => 7], $this->reverse($con, 0));
        $this->assertSame(['already_reversed' => true, 'id_recibos' => 7], $this->reverse($con, 0));
        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 0, 8));
        $this->assertBooked(false, 8, $this->book($con, 1, 8));

        $this->assertSame(['already_reversed' => true, 'id_recibos' => 7], $this->reverse($con, 0), 'A late reversal of cycle 0 leaves cycle 1 alone.');
        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 0, 9));
        $this->assertSame([['0', '{"id_recibos":7}', '1'], ['1', '{"id_recibos":8}', '0']], $this->rows($con, self::ROWS));
        $this->assertSame([['8', '1', '0']], $this->rows($con, self::PREVIOUS));
    }

    public function test_an_active_booking_takes_the_higher_cycle_that_finds_it(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);

        $this->assertBooked(true, 7, $this->book($con, 2, 8));
        $this->assertBooked(true, 7, $this->book($con, 1, 9));
        $this->assertSame(['already_reversed' => true], $this->reverse($con, 1), 'It is of cycle 2 now.');

        $this->assertSame([['2', '{"id_recibos":7}', '0']], $this->rows($con, self::ROWS));
        $this->assertSame([['7', '2', '0']], $this->rows($con, self::PREVIOUS));
    }

    public function test_a_reversal_that_arrives_first_leaves_a_mark_that_ends_its_cycle(): void
    {
        $con = $this->database();

        $this->assertSame(['nothing_to_reverse' => true, 'replayed' => false], $this->reverse($con, 1));
        $this->assertSame(['nothing_to_reverse' => true, 'replayed' => true], $this->reverse($con, 1));
        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 0, 7));
        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 1, 7));
        $this->assertSame([['1', null, 'reversal-1']], $this->rows($con, 'SELECT ciclo, referencia, llave_reversion FROM ams_registro_contable'));

        $this->assertBooked(false, 7, $this->book($con, 2, 7));
    }

    public function test_reversing_a_cycle_whose_booking_is_late_undoes_the_earlier_one_for_good(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);

        $this->assertSame(['already_reversed' => false, 'id_recibos' => 7], $this->reverse($con, 1));
        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 1, 8));
        $this->assertSame([['1', '{"id_recibos":7}', '1']], $this->rows($con, self::ROWS));
        $this->assertSame([['7', '1', '1']], $this->rows($con, self::PREVIOUS));
    }

    public function test_a_voucher_staff_annulled_ends_its_cycle(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);
        $con->query("UPDATE comprobante_cab SET estado = '0'");

        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 0, 8));
        $this->assertBooked(false, 8, $this->book($con, 1, 8));
        $this->assertSame([['0', '{"id_recibos":7}', '1'], ['1', '{"id_recibos":8}', '0']], $this->rows($con, self::ROWS));

        $con->query("UPDATE comprobante_cab SET estado = '0'");
        $this->assertSame(['already_reversed' => false, 'id_recibos' => 8], $this->reverse($con, 1), 'Its reversal is accepted.');
    }

    public function test_a_voucher_with_a_reversal_of_its_own_ends_its_cycle(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);
        $this->insertVoucher($con, 2005, 7);

        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 0, 8));
    }

    public function test_a_document_is_looked_for_before_its_message_is_checked(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);
        $registry = new RegistroContable($con, new AmsRequest([]));

        $this->assertBooked(true, 7, $registry->book($this->payment(0), fn () => throw new InvalidPayloadException('Another year.')));
    }

    public function test_a_failed_write_records_nothing_and_leaves_the_earlier_cycle_as_it_was(): void
    {
        $con = $this->database();
        $fail = fn (int $cycle) => (new RegistroContable($con, new AmsRequest([])))->book($this->payment($cycle), fn (): AsientoContable => $this->entry(function () use ($con): array {
            $this->insertVoucher($con, 5, 99);

            throw new RuntimeException('No accounts.');
        }));

        foreach ([0, 1] as $cycle) {
            try {
                $fail($cycle);
                $this->fail('The failure was swallowed.');
            } catch (RuntimeException $e) {
                $this->assertSame('No accounts.', $e->getMessage());
            }
            if ($cycle === 0) {
                $this->assertSame([], $this->rows($con, self::ROWS));
                $this->book($con, 0, 7);
                $this->reverse($con, 0);
            }
        }

        $this->assertSame([['0', '{"id_recibos":7}', '1']], $this->rows($con, self::ROWS));
        $this->assertSame([['7', '0', '1']], $this->rows($con, self::PREVIOUS));
        $this->assertSame([['7']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab'));
    }

    public function test_of_two_bookings_at_once_the_second_answers_what_the_first_booked(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();

        $answer = (new RegistroContable($con, $this->request('key-0')))->book($this->payment(0), function () use ($con, $other): AsientoContable {
            $this->book($other, 0, 7);

            return $this->receipt($con, 8);
        });

        $this->assertBooked(true, 7, $answer);
        $this->assertSame([['7']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab'));
    }

    /**
     * What the first booked can also stop the second: its number is taken, or
     * its installment paid. AMS reads a `data.*` answer as proof that nothing
     * is booked, so that one must not be the answer.
     */
    public function test_a_booking_that_fails_because_the_same_one_was_made_meanwhile_answers_it(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();
        $book = function (int $cycle, bool $isMadeMeanwhile) use ($con, $other): AmsAnswer {
            return (new RegistroContable($con, $this->request("key-{$cycle}")))->book($this->payment($cycle), function () use ($other, $cycle, $isMadeMeanwhile): never {
                if ($isMadeMeanwhile) {
                    $this->book($other, $cycle, 7);
                }

                throw new AmsFailure(AmsAnswer::INSTALLMENT_NOT_OPEN);
            });
        };

        $this->assertRefused(AmsAnswer::INSTALLMENT_NOT_OPEN, fn (): AmsAnswer => $book(0, false));
        $this->assertBooked(true, 7, $book(0, true));
        $this->reverse($con, 0);
        $this->assertRefused(AmsAnswer::INSTALLMENT_NOT_OPEN, fn (): AmsAnswer => $book(1, false));
    }

    public function test_a_booking_an_earlier_release_makes_meanwhile_is_answered(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();

        $answer = (new RegistroContable($con, $this->request('key-0')))->book($this->payment(0), function () use ($con, $other): AsientoContable {
            $this->insertVoucher($other, 5, 7);
            $other->query("INSERT INTO ams_electronic_payment_vouchers (electronic_payment_id, id_recibos, booking_cycle, created_at) VALUES ('P1', 7, 0, NOW())");

            return $this->receipt($con, 8);
        });

        $this->assertBooked(true, 7, $answer);
        $this->assertSame([['0', '{"id_recibos":7}', '0']], $this->rows($con, self::ROWS));
    }

    public function test_a_booking_reversed_meanwhile_is_not_left_booked(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();
        $registry = new RegistroContable($con, $this->request('key-0'));

        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $registry->book($this->payment(0), function () use ($con, $other): AsientoContable {
            $this->reverse($other, 0);

            return $this->receipt($con, 8);
        }));
        $this->assertSame([], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab'));
        $this->assertSame([], $this->rows($con, self::PREVIOUS));
    }

    public function test_a_document_is_locked_in_both_registries_while_it_changes(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();
        $this->book($con, 0, 7);

        $locked = [];
        (new RegistroContable($con, $this->request('reversal-0')))->reverse([$this->payment(0)], function () use ($other, &$locked): void {
            foreach (['ams_registro_contable', 'ams_electronic_payment_vouchers'] as $table) {
                try {
                    $other->query("SELECT 1 FROM {$table} FOR UPDATE NOWAIT");
                } catch (mysqli_sql_exception $e) {
                    $locked[$table] = $e->getCode();
                }
            }
        });

        $this->assertSame(['ams_registro_contable' => 1205, 'ams_electronic_payment_vouchers' => 1205], $locked);
    }

    public function test_a_booking_that_arrives_between_the_look_and_the_mark_is_reversed(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();
        $payments = array_map(fn (string $id): DocumentoContable => DocumentoContable::electronicPayment($id, 0), ['P1', 'P5', 'P9']);
        $book = fn (mysqli $connection, int $index): AmsAnswer => (new RegistroContable($connection, new AmsRequest([])))->book($payments[$index], fn (): AsientoContable => $this->receipt($connection, $index + 1));
        $book($con, 0);
        // Between the two, so the locks on the first do not reach the last.
        $book($con, 1);

        $undone = [];
        (new RegistroContable($con, new AmsRequest([])))->reverse([$payments[0], $payments[2]], function (DocumentoContable $document) use ($book, $other, &$undone): void {
            if ($undone === []) {
                $book($other, 2);
            }
            $undone[] = $document->id;
        });

        $this->assertSame(['P1', 'P1', 'P9'], $undone, 'The first pass was rolled back.');
        $this->assertSame([['P1', '1'], ['P5', '0'], ['P9', '1']], $this->rows($con, 'SELECT documento, reversado_en IS NOT NULL FROM ams_registro_contable ORDER BY documento'));
    }

    public function test_of_two_audits_at_once_the_second_answers_what_the_first_wrote(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();
        $con->query(RegistroContable::CREATE_TABLE);
        $other->begin_transaction();
        $other->query("INSERT INTO ams_registro_contable (tipo_documento, documento, ciclo, llave, referencia, creado_en) VALUES ('payroll_sheet', '41', 0, 'key', '{\"id\":8}', NOW())");
        $this->commitShortly($other);

        $answer = (new RegistroContable($con, $this->request('key')))->record(DocumentoContable::payrollSheet('41', false), 'Guardada.', $this->neverPrepared(...));

        $this->assertSame([200, 'recorded', 8, true], [$answer->status, $answer->body['outcome'], $answer->body['id'], $answer->body['replayed']]);
    }

    public function test_the_reversal_of_a_payment_waits_for_an_ica_installment_being_booked(): void
    {
        $con = $this->database();
        $other = $this->secondConnection();
        $other->query('SET SESSION innodb_lock_wait_timeout = 1');

        $answer = (new RegistroContable($con, $this->request('key-0')))->book(DocumentoContable::icaElectronicPayment('P1', 50, 1, 0), function () use ($con, $other): AsientoContable {
            try {
                $this->reverse($other, 0);
                $this->fail('It left its mark without seeing the installment.');
            } catch (mysqli_sql_exception $e) {
                $this->assertSame(1205, $e->getCode(), $e->getMessage());
            }

            return $this->receipt($con, 7);
        });

        $this->assertBooked(false, 7, $answer);
        $this->assertCount(1, (new RegistroContable($other, new AmsRequest([])))->icaInstallmentsOf($this->payment(0)));
    }

    public function test_a_repeated_number_that_is_not_the_document_is_an_error(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE other (id INT PRIMARY KEY)');
        $con->query('INSERT INTO other VALUES (1)');

        $this->expectException(mysqli_sql_exception::class);

        (new RegistroContable($con, new AmsRequest([])))->book($this->payment(0), fn (): AsientoContable => $this->entry(fn () => $con->query('INSERT INTO other VALUES (1)')));
    }

    public function test_a_dry_run_answers_the_entries_and_saves_nothing(): void
    {
        $con = $this->database();
        $dryRun = new RegistroContable($con, new AmsRequest([], isDryRun: true));

        $this->assertSame(
            [['account' => '1110', 'debit' => '1500.50', 'credit' => '0'], ['account' => '1305', 'debit' => '0', 'credit' => '1500.50']],
            $dryRun->book($this->payment(0), fn (): AsientoContable => $this->entry($this->neverPrepared(...)))->body['entries'],
        );
        $this->assertSame([], $this->rows($con, self::ROWS));

        $this->book($con, 0, 7);
        $this->assertBooked(true, 7, $dryRun->book($this->payment(1), $this->neverPrepared(...)));
        $this->assertSame([['0', '{"id_recibos":7}', '0']], $this->rows($con, self::ROWS), 'Not even the higher cycle.');

        $this->assertRefused(AmsAnswer::PAYLOAD_INVALID, fn (): array => $dryRun->reverse([$this->payment(0)], $this->neverPrepared(...)));
    }

    public function test_a_document_only_the_previous_registry_has_is_adopted(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE ams_electronic_payment_vouchers (electronic_payment_id VARCHAR(26) NOT NULL PRIMARY KEY, id_recibos INT NOT NULL, created_at DATETIME NOT NULL)');
        $con->query("INSERT INTO ams_electronic_payment_vouchers VALUES ('P1', 7, '2026-01-10 08:00:00')");
        $this->insertVoucher($con, 5, 7);

        $this->assertBooked(true, 7, $this->book($con, 0, 8));
        $this->assertSame([['0', '{"id_recibos":7}', '2026-01-10 08:00:00', null]], $this->rows($con, 'SELECT ciclo, referencia, creado_en, llave FROM ams_registro_contable'));
        $this->assertSame([['P1', '7', '2026-01-10 08:00:00', '0', null]], $this->rows($con, 'SELECT * FROM ams_electronic_payment_vouchers'));
    }

    public function test_where_the_registries_differ_the_previous_one_is_right(): void
    {
        $con = $this->database();
        $this->book($con, 0, 7);

        // An earlier release reversed it, and booked it again in its next cycle.
        $con->query('UPDATE ams_electronic_payment_vouchers SET reversed_at = NOW()');
        $this->assertRefused(AmsAnswer::BOOKING_REVERSED, fn (): AmsAnswer => $this->book($con, 0, 8));
        $this->insertVoucher($con, 5, 8);
        $con->query('UPDATE ams_electronic_payment_vouchers SET id_recibos = 8, booking_cycle = 1, reversed_at = NULL');

        $this->assertBooked(true, 8, $this->book($con, 1, 9));
        $this->assertSame([['0', '{"id_recibos":7}', '1'], ['1', '{"id_recibos":8}', '0']], $this->rows($con, self::ROWS));
        $this->assertSame(['already_reversed' => false, 'id_recibos' => 8], $this->reverse($con, 1));
    }

    public function test_a_booking_an_earlier_release_made_over_a_mark_is_right(): void
    {
        $con = $this->database();
        $this->reverse($con, 0);
        $this->insertVoucher($con, 5, 7);
        $con->query("INSERT INTO ams_electronic_payment_vouchers (electronic_payment_id, id_recibos, booking_cycle, created_at) VALUES ('P1', 7, 0, NOW())");

        $this->assertBooked(true, 7, $this->book($con, 0, 8));
        $this->assertSame([['0', '{"id_recibos":7}', '0']], $this->rows($con, self::ROWS));
    }

    public function test_every_kind_of_document_is_kept_in_the_registry_it_had(): void
    {
        $con = $this->database();
        $voucher = ['tipo_comp' => 3, 'numerotipo' => 7];
        foreach ([
            [DocumentoContable::icaElectronicPayment('P1', 50, 2, 1), ['id_recibos' => 7], 'electronic_payment_id, id_industria, installment, id_recibos, booking_cycle', ['P1', '50', '2', '7', '1']],
            [DocumentoContable::agreementPayment(31, 1), ['id_recibos' => [7, 8]], 'payment_consecutive, id_recibos, booking_cycle', ['31', '[7,8]', '1']],
            [DocumentoContable::settlement(ContabilizacionLiquidacion::EXEMPTION, 5, 1), ['tipo_comp' => 33, 'numerotipo' => 7], 'tipo_comp, ams_consecutive, numerotipo, booking_cycle', ['33', '5', '7', '1']],
            [DocumentoContable::icaPosting('declaration:D1:voucher:1'), $voucher, 'posting_key, tipo_comp, numerotipo', ['declaration:D1:voucher:1', '3', '7']],
            [DocumentoContable::icaPosting('other'), $voucher, 'posting_key, tipo_comp, numerotipo', ['other', '3', '7']],
        ] as [$document, $reference, $columns, $row]) {
            $con->query("DROP TABLE IF EXISTS {$document->previousTable}");
            foreach ($document->vouchers($reference) as $key) {
                $this->insertVoucher($con, $key->type, $key->number);
            }
            $registry = new RegistroContable($con, new AmsRequest([]));
            $registry->book($document, fn (): AsientoContable => $this->entry(fn (): array => $reference));

            $this->assertSame([$row], $this->rows($con, "SELECT {$columns} FROM {$document->previousTable}"), $document->type);
            $con->query("DELETE FROM ams_registro_contable WHERE tipo_documento = '{$document->type}'");
            $this->assertSame([...['already_processed' => true], ...$reference], array_intersect_key($registry->book($document, $this->neverPrepared(...))->body, ['already_processed' => true, ...$reference]), $document->type);

            $registry->reverse([$document], static function (): void {
            });
            $this->assertSame([['1']], $this->rows($con, "SELECT reversed_at IS NOT NULL FROM {$document->previousTable}"), $document->type);
        }
    }

    public function test_an_ica_posting_has_a_previous_row_per_cycle(): void
    {
        $con = $this->database();
        $registry = new RegistroContable($con, new AmsRequest([]));
        $undo = static function (): void {
        };
        foreach ([0, 1] as $cycle) {
            $number = 7 + $cycle;
            $this->insertVoucher($con, 3, $number);
            $registry->book(DocumentoContable::icaPosting("declaration:D_1:voucher:{$cycle}"), fn (): AsientoContable => $this->entry(fn (): array => ['tipo_comp' => 3, 'numerotipo' => $number]));
            if ($cycle === 0) {
                $registry->reverse([DocumentoContable::icaPosting('declaration:D_1:voucher:0')], $undo);
            }
        }
        // Another document its pattern must not match, and what a void of an earlier release wrote.
        $con->query("INSERT INTO ams_ica_tax_postings (posting_key, operation, tipo_comp, numerotipo, created_at) VALUES ('declaration:DX1:voucher:0', 'accrual', 3, 9, NOW()), ('declaration:D_1:voucher_reversal:0', 'void', 2003, 7, NOW())");
        $con->query('DELETE FROM ams_registro_contable');

        $this->assertSame(200, $registry->book(DocumentoContable::icaPosting('declaration:D_1:voucher:1'), $this->neverPrepared(...))->status);
        $this->assertSame([['0', '{"tipo_comp":3,"numerotipo":7}', '1'], ['1', '{"tipo_comp":3,"numerotipo":8}', '0']], $this->rows($con, self::ROWS));
    }

    public function test_the_migration_creates_the_table_and_fills_it_from_the_previous_registries(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos INT, valor DOUBLE, fecha DATE)');
        $con->query("INSERT INTO tesoreciboscaja VALUES (7, 1000, '2026-01-10')");
        $registry = new RegistroContable($con, new AmsRequest([]));
        foreach ([
            [$this->payment(0), ['id_recibos' => 7]],
            [DocumentoContable::icaElectronicPayment('P2', 50, 1, 3), ['id_recibos' => 9]],
            [DocumentoContable::agreementPayment(31, 0), ['id_recibos' => [7, 8]]],
            [DocumentoContable::settlement(ContabilizacionLiquidacion::FORGIVENESS, 5, 0), ['tipo_comp' => 18, 'numerotipo' => 4]],
            [DocumentoContable::icaPosting('declaration:D1:voucher:2'), ['tipo_comp' => 3, 'numerotipo' => 4]],
            [DocumentoContable::icaPosting('other'), ['tipo_comp' => 0, 'numerotipo' => 0]],
        ] as [$document, $reference]) {
            $registry->book($document, fn (): AsientoContable => $this->entry(fn (): array => $reference));
        }
        $con->query("INSERT INTO comprobante_cab (tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (18, 4, '2026-02-01', '', 500, 500, 500, 0, '1')");
        $con->query('UPDATE ams_settlement_vouchers SET reversed_at = NOW()');
        // As it was before cycles, and what a void of an earlier release wrote.
        $con->query('ALTER TABLE ams_electronic_payment_vouchers DROP COLUMN booking_cycle, DROP COLUMN reversed_at');
        $con->query("INSERT INTO ams_ica_tax_postings (posting_key, operation, tipo_comp, numerotipo, created_at) VALUES ('declaration:D1:voucher_reversal:2', 'void', 2003, 4, NOW())");
        $columns = 'SELECT tipo_documento, documento, ciclo, referencia, reversado_en IS NOT NULL FROM ams_registro_contable ORDER BY tipo_documento, documento';
        $con->query("UPDATE ams_registro_contable SET reversado_en = NOW() WHERE tipo_documento = 'forgiveness'");
        $expected = $this->rows($con, $columns);
        $this->assertCount(6, $expected);
        $con->query('DROP TABLE ams_registro_contable');

        $this->migrate($con, '2026_12_31_000181_create_ams_registro_contable');
        $this->migrate($con, '2026_12_31_000181_create_ams_registro_contable');

        $this->assertSame($expected, $this->rows($con, $columns));
        $this->assertSame(
            [['electronic_payment', '1000.00', '2026-01-10'], ['forgiveness', '500.00', '2026-02-01']],
            $this->rows($con, 'SELECT tipo_documento, valor, fecha FROM ams_registro_contable WHERE valor IS NOT NULL ORDER BY tipo_documento'),
        );
    }

    public function test_the_migration_only_creates_the_table_where_ams_never_booked(): void
    {
        $con = $this->throwawayDatabase();

        $this->migrate($con, '2026_12_31_000181_create_ams_registro_contable');

        $this->assertSame([[RegistroContable::TABLE]], $this->rows($con, 'SHOW TABLES'));
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        return $con;
    }

    private function payment(int $cycle): DocumentoContable
    {
        return DocumentoContable::electronicPayment('P1', $cycle);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function request(string $key, array $body = []): AmsRequest
    {
        return new AmsRequest($body, $key, 1);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function book(mysqli $con, int $cycle, int $receipt, array $body = []): AmsAnswer
    {
        return (new RegistroContable($con, $this->request("key-{$cycle}", $body)))->book($this->payment($cycle), fn (): AsientoContable => $this->receipt($con, $receipt));
    }

    /**
     * @return array<string, mixed>
     */
    private function reverse(mysqli $con, int $cycle): array
    {
        return (new RegistroContable($con, $this->request("reversal-{$cycle}")))->reverse([$this->payment($cycle)], static function (DocumentoContable $document, array $reference) use ($con): void {
            $con->query("UPDATE comprobante_cab SET estado = '0' WHERE tipo_comp = 5 AND numerotipo = {$reference['id_recibos']}");
        });
    }

    private function receipt(mysqli $con, int $number): AsientoContable
    {
        return $this->entry(function () use ($con, $number): array {
            $this->insertVoucher($con, 5, $number);

            return ['id_recibos' => $number];
        });
    }

    private function entry(Closure $write): AsientoContable
    {
        return new AsientoContable([
            ['account' => '1110', 'debit' => 1500.5, 'credit' => 0.0],
            ['account' => '1305', 'debit' => '0', 'credit' => '1500.50'],
        ], 1500.5, '2026-12-30', $write);
    }

    private function insertVoucher(mysqli $con, int $type, int $number): void
    {
        $con->query("INSERT INTO comprobante_cab (tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$type}, {$number}, '2026-12-30', '', 0, 0, 0, 0, '1')");
    }

    private function neverPrepared(): never
    {
        $this->fail('It was already booked, or nothing was to be written.');
    }

    private function assertBooked(bool $isReplay, int $receipt, AmsAnswer $answer, string $message = ''): void
    {
        $this->assertSame([200, 'booked', $isReplay, $isReplay, $receipt], [$answer->status, $answer->body['outcome'], $answer->body['already_processed'], $answer->body['replayed'], $answer->body['id_recibos'] ?? null], $message);
    }

    private function assertRefused(string $code, Closure $call): void
    {
        try {
            $call();
        } catch (AmsFailure $e) {
            $this->assertSame($code, $e->amsCode);

            return;
        }
        $this->fail("It was not refused with {$code}.");
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return $con->query($sql)->fetch_all(MYSQLI_NUM);
    }
}
