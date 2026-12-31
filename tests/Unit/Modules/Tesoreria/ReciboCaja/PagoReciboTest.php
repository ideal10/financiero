<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Money\Cents;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\Parametros\AjustesRecibo;
use Modules\Tesoreria\ReciboCaja\CuentaRecaudo;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\PagoRecibo;
use Modules\Tesoreria\ReciboCaja\ReciboCaja;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PuenteAms\GeneratesCases;

/**
 * How the debits of a receipt's voucher are split among the bank accounts the
 * money entered and the short payment (ReciboCajaRecorderTest saves them).
 */
final class PagoReciboTest extends TestCase
{
    use GeneratesCases;

    public function test_a_split_writes_whole_pesos_without_float_noise(): void
    {
        // round(1000000 - 335000, 10) is 665000.0000000001 since PHP 8.4, and was written so.
        $lines = $this->payment(1000000, ['A' => 335000, 'B' => 665000])->distribute([$this->line('1000000')], 'A');

        $this->assertSame([['A', '335000', '0'], ['B', '665000', '0']], $this->amounts($lines));
    }

    public function test_a_line_is_cut_where_an_account_is_full_and_the_rest_follows(): void
    {
        $lines = $this->payment(800.25, ['A' => 300.25, 'B' => 500], short: 99.75)->distribute([
            $this->line('0', '200', 'X'), $this->line('200'), $this->line('300.25'), $this->line('400'), $this->line('100'),
        ], 'A');

        $this->assertSame([
            ['X', '0', '200'],
            ['A', '200', '0'],
            ['A', '100.25', '0'], ['B', '200', '0'],
            ['B', '300', '0'], ['C', '100', '0'],
            ['C', '100', '0'],
        ], $this->amounts($lines), 'The voucher has 100.25 more than the settlement: they stay in the last line.');
        $this->assertSame('Menor valor pagado: Predial', $lines[5]->detail);
    }

    /** Las cuotas y los porcentajes de algunos ingresos dejan líneas con fracciones de centavo. */
    public function test_fractions_of_a_cent_stay_in_the_last_part_of_their_line(): void
    {
        $third = '333.3333333333';

        $lines = $this->payment(1000, ['A' => 400, 'B' => 600])->distribute([$this->line($third), $this->line($third), $this->line($third)], 'A');

        $this->assertSame([['A', $third, '0'], ['A', '66.67', '0'], ['B', '266.6633333333', '0'], ['B', $third, '0']], $this->amounts($lines));
    }

    public function test_every_account_gets_its_share_and_the_parts_add_up_to_their_lines(): void
    {
        $this->eachCase(3000, function (): array {
            $lines = array_map(fn (): string => (string) $this->pesos(10).($this->chance(40) ? '.'.$this->random->getInt(10, 99) : ''), range(1, $this->random->getInt(1, 12)));
            $total = Cents::sum(array_map(Cents::fromString(...), $lines));
            $marks = array_unique([...array_map(fn (): int => $this->random->getInt(1, $total - 1), range(1, $this->random->getInt(1, 4))), $total]);
            sort($marks);
            $shares = array_map(static fn (int $mark, int $previous): int => $mark - $previous, $marks, [0, ...array_slice($marks, 0, -1)]);

            return ['lines' => $lines, 'shares' => $shares];
        }, function (array $receipt): void {
            $accounts = array_combine(array_slice(['A', 'B', 'D', 'E', 'F'], 0, count($receipt['shares'])), $receipt['shares']);
            $total = array_sum($accounts);

            $lines = $this->payment($total / 100, array_map(static fn (int $share): float => $share / 100, $accounts))
                ->distribute(array_map($this->line(...), $receipt['lines']), 'A');

            $inCents = array_map(static fn (ComprobanteLine $line): array => ['account' => $line->account, 'debit' => Cents::fromString($line->debit), 'credit' => 0], $lines);
            $this->assertSame($accounts, $this->balances($inCents));
            $this->assertNotContains(0, array_column($inCents, 'debit'));
            $this->assertLessThanOrEqual(count($receipt['lines']) + count($accounts) - 1, count($lines));
        });
    }

    public function test_a_voucher_that_does_not_reach_every_account_is_refused(): void
    {
        $this->expectException(InvalidReciboCaja::class);
        $this->expectExceptionMessage('no alcanza para repartir lo recibido');

        $this->payment(1000, ['A' => 400, 'B' => 600])->distribute([$this->line('400')], 'A');
    }

    public function test_the_accounts_must_add_up_to_the_cent(): void
    {
        $this->expectException(InvalidReciboCaja::class);
        $this->expectExceptionMessage('suman $999.99 y se recibieron $1,000.00');

        $this->payment(1000, ['A' => 400, 'B' => 599.99]);
    }

    /**
     * @param  array<string, int|float>  $accounts  account => what entered it
     * @param  float  $short  what is missing to the settlement, which goes to the account C
     */
    private function payment(int|float $received, array $accounts, float $short = 0.0): PagoRecibo
    {
        return PagoRecibo::of(
            new ReciboCaja(
                TipoRecibo::PropertyTax,
                '31',
                '2026-03-10',
                '2026',
                '8',
                ReciboCaja::BANK,
                (string) array_key_first($accounts),
                '',
                '',
                paymentKind: $short > 0 ? PagoRecibo::SHORT : '',
                received: $received,
                bankAccounts: array_map(static fn (string $number, int|float $value): CuentaRecaudo => new CuentaRecaudo($number, $value), array_keys($accounts), $accounts),
            ),
            $received + $short,
            new AjustesRecibo(shortAccount: 'C', shortLimit: 1000.0),
            static fn (string $number): string => $number,
        );
    }

    private function line(string $debit, string $credit = '0', string $account = 'A'): ComprobanteLine
    {
        return new ComprobanteLine($account, '900', '01', 'Predial', $debit, $credit);
    }

    /**
     * @param  list<ComprobanteLine>  $lines
     * @return list<array{string, string, string}>
     */
    private function amounts(array $lines): array
    {
        return array_map(static fn (ComprobanteLine $line): array => [$line->account, $line->debit, $line->credit], $lines);
    }
}
