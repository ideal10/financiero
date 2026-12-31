<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIca;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PagoElectronico\ElectronicPaymentTables;

/**
 * Generated ICA returns, corrections and slips, with the arithmetic of the
 * form: taxes less credits (lines 33 and 34), interest, line 38 rounded to
 * thousands and the voluntary payment. The lines have cents, as only line 38
 * rounds. Each one is a dry run, so the entries are those of a booking.
 */
final class GeneratedIcaPostingsTest extends TestCase
{
    use ElectronicPaymentTables;
    use GeneratesCases;

    private const string BANK = '111005';

    private const string RECEIVABLE = '130508001';

    private const string ROUNDING = '421005';

    /** Concept => [receivable, income]; those of one account pair with RECEIVABLE. */
    private const array ACCOUNTS = [
        '04' => [self::RECEIVABLE, '410501'], '05' => ['130509001', '410502'], '06' => ['130510001', '410503'], '00' => ['130511001', '410504'], 'P16' => ['130512001', '410505'],
        'P11' => [null, '240501'], 'P12' => [null, '240502'],
    ];

    public function test_a_return_books_its_lines_and_its_rounding(): void
    {
        $con = $this->chart();

        $this->eachCase(1500, $this->declaration(...), fn (array $return) => $this->assertAccrualIsBooked($con, 'accrual', $return));
    }

    public function test_a_correction_books_the_difference_between_both_returns(): void
    {
        $con = $this->chart();

        $this->eachCase(500, function (): array {
            [$replaced, $new] = [$this->declaration(), $this->declaration()];
            $difference = static fn (string $field): int => $new[$field] - $replaced[$field];
            $lines = $new['lines'];
            foreach ($replaced['lines'] as $code => $amount) {
                $lines[$code] = ($lines[$code] ?? 0) - $amount;
            }

            return ['lines' => array_filter($lines), 'rounding' => $difference('rounding'), 'favor' => $difference('favor'), 'total' => $difference('total')];
        }, fn (array $correction) => $this->assertAccrualIsBooked($con, 'adjustment', $correction));
    }

    public function test_a_slip_enters_the_bank_whole(): void
    {
        $con = $this->chart();

        $this->eachCase(1000, function (): array {
            $lines = [];
            foreach (['04', '05', '06', '00', 'P16'] as $code) {
                $lines[$code] = $this->chance(70) ? $this->pesos() * 100 : 0;
            }

            return ['lines' => [...$lines, '04' => $lines['04'] + 100]];
        }, function (array $slip) use ($con): void {
            $total = array_sum($slip['lines']);
            $receipt = fn (int $total): array => $this->entries($con, 'receipt', $slip['lines'], ['total' => Cents::toString($total), 'rounding_adjustment' => '0', 'slip' => ['number' => 7], 'debit_account' => self::BANK]);

            $expected = [['account' => self::BANK, 'debit' => $total, 'credit' => 0]];
            foreach ($slip['lines'] as $code => $amount) {
                $expected[] = ['account' => self::ACCOUNTS[$code][0], 'debit' => 0, 'credit' => $amount];
            }
            $this->assertSame($this->balances($expected), $this->balances($receipt($total)));
            $this->assertMismatch(static fn () => $receipt($total + 100));
        });
    }

    /**
     * @param  array{lines: array<array-key, int>, rounding: int, favor: int, total: int}  $return
     */
    private function assertAccrualIsBooked(mysqli $con, string $operation, array $return): void
    {
        $book = fn (int $favor): array => $this->entries($con, $operation, $return['lines'], [
            'rounding_adjustment' => Cents::toString($return['rounding']), 'favor_balance' => Cents::toString($favor), 'total' => Cents::toString($return['total']),
        ]);

        $expected = [
            ['account' => self::RECEIVABLE, 'debit' => $return['rounding'], 'credit' => 0],
            ['account' => self::ROUNDING, 'debit' => 0, 'credit' => $return['rounding']],
        ];
        foreach ($return['lines'] as $code => $amount) {
            [$receivable, $other] = self::ACCOUNTS[$code];
            $expected[] = ['account' => $receivable ?? self::RECEIVABLE, 'debit' => $amount, 'credit' => 0];
            $expected[] = ['account' => $other, 'debit' => 0, 'credit' => $amount];
        }
        $this->assertSame($this->balances($expected), $this->balances($book($return['favor'])));
        $this->assertMismatch(static fn () => $book($return['favor'] + 1));
    }

    private function assertMismatch(callable $book): void
    {
        try {
            $book();
        } catch (AmountMismatch) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('Lines that do not add up were taken.');
    }

    /**
     * The entries of a dry run, in cents.
     *
     * @param  array<array-key, int>  $lines
     * @param  array<string, mixed>  $fields
     * @return list<array{account: string, debit: int, credit: int}>
     */
    private function entries(mysqli $con, string $operation, array $lines, array $fields): array
    {
        $posting = [
            'posting_key' => 'declaration:D:voucher:0', 'operation' => $operation, 'date' => '2026-12-30', 'tercero' => '900',
            'declaration' => ['number' => 1, 'version' => 1, 'fiscal_year' => 2025, 'income_code' => '04'], 'user_document' => '1010',
            'lines' => array_map(static fn (int|string $code, int $amount): array => ['code' => (string) $code, 'amount' => Cents::toString($amount), 'label' => 'ICA'], array_keys($lines), $lines),
            ...$fields,
        ];

        return array_map(
            static fn (array $entry): array => ['account' => $entry['account'], 'debit' => Cents::fromString($entry['debit']), 'credit' => Cents::fromString($entry['credit'])],
            (new ContabilizacionIca($con, new AmsRequest($posting, 'declaration:D:voucher:0', 1, isDryRun: true)))->post()->body['entries'],
        );
    }

    /**
     * @return array{lines: array<array-key, int>, rounding: int, favor: int, total: int}
     */
    private function declaration(): array
    {
        $cents = fn (int $percent): int => $this->chance($percent) ? $this->pesos() * 100 + ($this->chance(50) ? $this->random->getInt(0, 99) : 0) : 0;
        $taxes = ['04' => $cents(95), '05' => $cents(50), '06' => $cents(50), '00' => $cents(20)];
        $credits = ['P11' => -$cents(50), 'P12' => -$cents(30)];
        $interest = $cents(30);
        $voluntary = $this->chance(20) ? $this->pesos() * 100 : 0;

        $balance = array_sum($taxes) + array_sum($credits);
        $toPay = max($balance, 0) + $interest;
        $rounded = intdiv($toPay + 50_000, 100_000) * 100_000;
        $taxes['04'] += $voluntary;

        return [
            'lines' => array_filter([...$taxes, ...$credits, 'P16' => $interest]),
            'rounding' => $rounded - $toPay,
            'favor' => max(-$balance, 0),
            'total' => $rounded + $voluntary,
        ];
    }

    private function chart(): mysqli
    {
        $con = $this->electronicPaymentDatabase();
        $con->query("DELETE FROM conceptoscontables_det");
        foreach (self::ACCOUNTS as $concept => [$receivable, $other]) {
            if ($receivable !== null) {
                $this->seedConceptAccount($con, (string) $concept, $receivable, true);
            }
            $this->seedConceptAccount($con, (string) $concept, $other, false);
        }
        $con->query("UPDATE conceptoscontables_det SET tipo = 'C'");
        $con->query("INSERT INTO dominios VALUES ('CUENTA_MILES', '".self::ROUNDING."', '')");

        return $con;
    }
}
