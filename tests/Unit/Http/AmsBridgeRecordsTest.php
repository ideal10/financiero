<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\RegistroContable;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\TipoSalida;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\CashReceiptTables;

/**
 * api/bridge-records.php: what AMS compares every day with its own. What each
 * kind of voucher answers is in ContractVouchersTest.
 */
final class AmsBridgeRecordsTest extends TestCase
{
    use CashReceiptTables;
    use FakesAmsAnswers;
    use ServesApiScripts;

    public function test_the_copies_of_the_invoices(): void
    {
        $con = $this->serve();
        $this->invoice($con, ['idpredial' => 1201, 'fecha' => '2026-12-30', 'totaliquida' => 270000, 'estado' => 'S', 'ams_revision' => 1]);
        $expected = self::example('invoices');
        // Whatever the time zone of the database.
        $con->query('UPDATE tesoliquidapredial SET ams_synced_at = FROM_UNIXTIME('.strtotime($expected['items'][0]['synced_at']).')');

        $this->assertSame([200, $expected], $this->list('invoices', 'since=2026-01-01&after=0&limit=500'));

        // One of before the revisions, with the cents of then.
        $this->invoice($con, ['idpredial' => 900, 'fecha' => '2025-02-01', 'totaliquida' => 1500.5, 'estado' => 'N']);
        $this->assertSame([['consecutive' => 900, 'state' => 'N', 'total' => '1500.50', 'revision' => null, 'synced_at' => null]], $this->list('invoices', 'limit=1')[1]['items']);
    }

    public function test_a_page_follows_the_other(): void
    {
        $con = $this->serve();
        foreach ([40 => '2026-01-01', 7 => '2025-12-31', 100 => '2026-03-01', 9 => '2026-02-01'] as $number => $issuedOn) {
            $this->invoice($con, ['idpredial' => $number, 'fecha' => $issuedOn, 'estado' => 'S']);
        }
        $pages = [];
        $after = 0;
        do {
            [, $body] = $this->list('invoices', "limit=2&after={$after}");
            $pages[] = array_column($body['items'], 'consecutive');
            $after = $body['next_after'];
        } while ($body['items'] !== []);

        $this->assertSame([[7, 9], [40, 100], []], $pages);
        $this->assertSame(100, $after);
        $this->assertSame([9, 40, 100], array_column($this->list('invoices', 'since=2026-01-01')[1]['items'], 'consecutive'));
    }

    public function test_a_booking_says_what_stands_of_it_in_the_books(): void
    {
        $con = $this->serve();
        $this->receipt($con, ['id_recibos' => 501, 'valor' => 270000, 'cuentabanco' => '111006', 'fecha' => '2026-12-30', 'usuario' => 'AMS']);
        // The interest is recognized and collected, so its receivable goes up and down; what left the bank again did not come in.
        $this->voucher($con, 5, 501, [['111006', 250005, 0], ['111006', 0, 5], ['130507', 0, 250000], ['130508', 20000, 0], ['410507', 0, 20000], ['130508', 0, 20000], ['111006', 20000, 0]]);
        $this->booking($con, 17, 'electronic_payment', '01JGF0000000000000000000EP', '{"id_recibos":501}', 270000);
        $expected = self::example('bookings');

        [$status, $body] = $this->list('bookings', 'since=2026-01-01');

        $this->assertSame([200, $expected], [$status, [...$body, 'items' => [array_diff_key($body['items'][0], ['active' => true])]]]);
        $this->assertTrue($body['items'][0]['active']);

        // A peso that did not reach the bank, which the book still balances.
        $con->query("UPDATE comprobante_det SET cuenta = '130507' WHERE cuenta = '111006' AND valdebito = 20000");
        $this->assertBooking(['amount' => '270000', 'debit' => '250000', 'credit' => '250000', 'active' => true]);
        $con->query("UPDATE comprobante_det SET valcredito = 19999 WHERE cuenta = '410507'");
        $this->assertBooking(['debit' => '250000', 'credit' => '249999']);
    }

    /** Staff annulled it here: AMS still has it booked, and the registry too. */
    public function test_a_voucher_annulled_or_reversed_here_is_not_active(): void
    {
        $con = $this->serve();
        $this->receipt($con, ['id_recibos' => 501, 'valor' => 1000, 'cuentabanco' => '111006', 'usuario' => 'AMS']);
        $this->voucher($con, 5, 501, [['111006', 1000, 0], ['130507', 0, 1000]]);
        $this->booking($con, 1, 'electronic_payment', 'P1', '{"id_recibos":501}', 1000);
        $gone = ['amount' => '1000', 'debit' => '0', 'credit' => '0', 'reversed_at' => null, 'active' => false];

        $this->voucher($con, 2005, 501, [['130507', 1000, 0], ['111006', 0, 1000]]);
        $this->assertBooking($gone);
        $con->query('DELETE FROM comprobante_cab WHERE tipo_comp = 2005');
        $this->assertBooking(['debit' => '1000', 'active' => true]);
        (new ComprobanteStore($con))->annul(new ComprobanteKey(5, 501), $this->guard($con));
        $this->assertBooking($gone);
    }

    public function test_every_row_of_the_registry_is_listed(): void
    {
        $con = $this->serve();
        $this->voucher($con, 34, 13, [['111005', 129000, 0], ['290503', 0, 129000]]);
        $this->voucher($con, 2034, 13, [['290503', 7, 0], ['111005', 0, 7]]);
        $this->voucher($con, 5, 12, [['290503', 258000, 0], ['130507', 0, 258000]]);
        $this->receipt($con, ['id_recibos' => 12, 'valor' => 258000, 'cuentabanco' => '111005', 'usuario' => 'AMS']);
        $this->voucher($con, 18, 4, [['5101', 100, 0], ['1101', 0, 100]]);
        $this->booking($con, 1, 'agreement_payment', '9', '{"tipo_comp":34,"numerotipo":13,"id_recibos":[12]}', 129000);
        $this->booking($con, 2, 'forgiveness', '5', '{"tipo_comp":18,"numerotipo":4}', 100, cycle: 2);
        $this->booking($con, 3, 'declaration', '01JX', '{"tipo_comp":0,"numerotipo":0}', 0);
        $this->booking($con, 4, 'forgiveness', '6', null, null, reversedAt: '2026-12-31 08:00:00');
        $this->booking($con, 5, 'payroll_sheet', '41', '{"id":8}', null);

        $items = $this->list('bookings')[1]['items'];

        $seen = array_map(static fn (array $item): array => [$item['document_type'], $item['document_id'], $item['booking_cycle'], $item['amount'], $item['debit'], $item['credit'], $item['reversed_at'] !== null, $item['active']], $items);
        $this->assertSame([
            // The receipt leaves the bridge account with two payments; only this one came in with it.
            ['agreement_payment', '9', 0, '129000', '129000', '129000', false, true],
            ['forgiveness', '5', 2, '100', '100', '100', false, true],
            ['declaration', '01JX', 0, '0', '0', '0', false, true],
            ['forgiveness', '6', 0, null, '0', '0', true, false],
            ['payroll_sheet', '41', 0, null, '0', '0', false, true],
        ], $seen);
        $this->assertSame([null, ['id' => 8]], [$items[3]['reference'], $items[4]['reference']]);
        // The mark of a reversal is dated when it came.
        $this->assertSame(['6'], array_column($this->list('bookings', 'since=2026-12-31')[1]['items'], 'document_id'));

        // AMS reversed it and its voucher is still there.
        $con->query('UPDATE ams_registro_contable SET reversado_en = NOW() WHERE id = 2');
        $reversed = $this->list('bookings', 'after=1&limit=1')[1]['items'][0];
        $this->assertSame([false, '100'], [$reversed['active'], $reversed['debit']]);
    }

    public function test_the_cash_receipts_and_what_they_collected(): void
    {
        $con = $this->serve();
        $this->receipt($con, ['id_recibos' => 501, 'valor' => 270000, 'fecha' => '2026-12-30', 'tipo' => '1', 'id_recaudo' => 1201, 'origen_tipo' => 'invoice', 'origen_id' => '1201']);

        $this->assertSame([200, self::example('receipts')], $this->list('receipts', 'since=2026-01-01'));

        $this->invoice($con, ['idpredial' => 31, 'estado' => 'P', 'ams_document_type' => 'authorized_invoice']);
        foreach ([
            ['id_recibos' => 1, 'tipo' => '1', 'id_recaudo' => 31],
            ['id_recibos' => 2, 'tipo' => '1', 'id_recaudo' => 32],
            ['id_recibos' => 3, 'tipo' => '2', 'id_recaudo' => 31, 'estado' => 'N'],
            ['id_recibos' => 4, 'tipo' => '3', 'id_recaudo' => 31],
            // The number of these may be of an agreement payment, and nothing says so.
            ['id_recibos' => 5, 'tipo' => '1', 'id_recaudo' => 31, 'usuario' => 'AMS'],
            ['id_recibos' => 6, 'tipo' => '1', 'id_recaudo' => 31, 'usuario' => 'AMS', 'origen_tipo' => 'electronic_payment', 'origen_id' => '01JP'],
            // Payments of two agreements with the same number: one of AMS, and one of the desk here, which AMS knows by the invoice it collected.
            ['id_recibos' => 7, 'tipo' => '1', 'id_recaudo' => 9, 'usuario' => 'AMS', 'origen_tipo' => 'agreement_payment', 'origen_id' => '9'],
            ['id_recibos' => 8, 'tipo' => '1', 'id_recaudo' => 33, 'origen_tipo' => 'agreement_payment', 'origen_id' => '9'],
        ] as $receipt) {
            $this->receipt($con, $receipt);
        }

        $this->assertSame([
            [1, 'authorized_invoice', '31', 'S'], [2, 'invoice', '32', 'S'], [3, 'ica_liquidation', '31', 'N'], [4, 'other_collection', '31', 'S'],
            [5, null, null, 'S'], [6, 'electronic_payment', '01JP', 'S'],
            [7, 'agreement_payment', '9', 'S'], [8, 'authorized_invoice', '33', 'S'], [501, 'invoice', '1201', 'S'],
        ], array_map(static fn (array $item): array => [$item['receipt_number'], $item['source_type'], $item['source_id'], $item['state']], $this->list('receipts')[1]['items']));
    }

    public function test_what_a_receipt_paid_of_its_document_is_told_apart_from_what_came_in(): void
    {
        $con = $this->serve();
        $messages = new SalidasRepository($con);
        $messages->createTable();
        $this->receipt($con, ['id_recibos' => 1, 'valor' => 1499, 'ajuste_tipo' => 'menor', 'ajuste_valor' => 1]);
        $this->receipt($con, ['id_recibos' => 2, 'valor' => 1501, 'ajuste_tipo' => 'mayor', 'ajuste_valor' => 1]);
        // With the charge per receipt, which only the notice says.
        $this->receipt($con, ['id_recibos' => 3, 'valor' => 1599, 'ajuste_tipo' => 'menor', 'ajuste_valor' => 1]);
        $messages->queue(TipoSalida::PaymentReceipt, AvisoReciboCaja::key(3), 'invoice:31', ['amount' => '1500', 'received' => '1599', 'desk_fee' => '100'], 'ana');

        $this->assertSame([['1500', '1499'], ['1500', '1501'], ['1500', '1599']], array_map(static fn (array $item): array => [$item['amount'], $item['received']], $this->list('receipts')[1]['items']));
    }

    public function test_a_question_that_is_not_one_is_refused(): void
    {
        $this->serve();

        foreach (['', '?kind=terceros', '?kind=invoices&limit=501', '?kind=invoices&limit=0', '?kind=invoices&after=-1', '?kind=invoices&after=x', '?kind=invoices&since=2026-1-1', '?kind[]=invoices', "?kind=invoices&since=2026-01-01'"] as $query) {
            $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->call('bridge-records'.$query));
        }
    }

    /** AMS may ask before anybody signs in after an update, which is what runs the migrations. */
    public function test_it_answers_before_the_migrations_run(): void
    {
        $con = $this->serve();
        $con->query('ALTER TABLE tesoliquidapredial DROP COLUMN ams_revision, DROP COLUMN ams_document_type, DROP COLUMN ams_synced_at, DROP COLUMN ams_huella');
        $con->query('ALTER TABLE tesoreciboscaja DROP COLUMN origen_tipo, DROP COLUMN origen_id');

        $con->query('DROP TABLE ams_registro_contable');

        foreach (['receipts', 'bookings', 'invoices'] as $kind) {
            $this->assertSame([200, ['ok' => true, 'outcome' => 'listed', 'code' => null, 'retryable' => false, 'message' => 'Registros.', 'kind' => $kind, 'items' => [], 'next_after' => 3]], $this->list($kind, 'after=3'));
        }
    }

    /**
     * @param  array<string, mixed>  $expected
     */
    private function assertBooking(array $expected): void
    {
        $found = $this->list('bookings')[1]['items'][0];

        $this->assertSame($expected, array_intersect_key($found, $expected));
    }

    /**
     * @return array{0: int, 1: array<mixed>}
     */
    private function list(string $kind, string $query = ''): array
    {
        return $this->call("bridge-records?kind={$kind}&{$query}");
    }

    /**
     * @return array<string, mixed> the body the contract answers
     */
    private static function example(string $kind): array
    {
        return array_column(self::contractExample('bridge_records')['answers'], 'body', 'name')[$kind];
    }

    /**
     * @param  array<string, int|float|string>  $values
     */
    private function invoice(mysqli $con, array $values): void
    {
        $this->insert($con, 'tesoliquidapredial', ['fecha' => '2026-01-01', ...$values]);
    }

    /**
     * @param  array<string, int|float|string>  $values
     */
    private function receipt(mysqli $con, array $values): void
    {
        $this->insert($con, 'tesoreciboscaja', ['estado' => 'S', 'tipo' => '1', 'usuario' => 'ana', 'fecha' => '2026-01-01', ...$values]);
    }

    private function booking(mysqli $con, int $id, string $type, string $document, ?string $reference, ?int $amount, int $cycle = 0, ?string $reversedAt = null): void
    {
        $this->insert($con, RegistroContable::TABLE, array_filter([
            'id' => $id, 'tipo_documento' => $type, 'documento' => $document, 'ciclo' => $cycle, 'referencia' => $reference, 'valor' => $amount,
            'fecha' => $reversedAt === null ? '2026-12-30' : null, 'creado_en' => '2026-12-31 08:00:00', 'reversado_en' => $reversedAt,
        ], static fn (mixed $value): bool => $value !== null));
    }

    /**
     * @param  list<array{string, int, int}>  $lines  account, debit and credit
     */
    private function voucher(mysqli $con, int $type, int $number, array $lines): void
    {
        (new ComprobanteStore($con))->create($type, $number, '2026-12-30', 'X', array_map(static fn (array $line): ComprobanteLine => ComprobanteLine::ofCents($line[0], '900', '01', 'X', $line[1] * 100, $line[2] * 100), $lines), CabeceraTotals::Full, $this->guard($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), '1010');
    }

    private function serve(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => '1010', 'valor_final' => '2000-01-01']);
        $con->query(RegistroContable::CREATE_TABLE);
        $this->serveScripts();

        return $con;
    }
}
