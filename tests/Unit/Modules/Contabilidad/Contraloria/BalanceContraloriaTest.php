<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Contraloria;

use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\BalanceContraloria;
use Modules\Contabilidad\Contraloria\ReglasBalance;
use mysqli;
use PHPUnit\Framework\TestCase;

final class BalanceContraloriaTest extends TestCase
{
    use ContraloriaTables;

    public function test_the_annex_adds_the_movements_before_the_period_twice(): void
    {
        $con = $this->ledger();
        $this->voucher($con, 1, 102, '2025-12-31', [['110501001', 1000, 0]]);
        $this->voucher($con, 2, 6, '2025-06-01', [['110501001', 30, 0]]);
        $this->voucher($con, 3, 6, '2026-06-30', [['110501001', 5, 0]]);

        $annex = $this->calculate($con, ReglasBalance::anexo6(), 5, '2026-01-01', '2026-06-31');
        $f01 = $this->calculate($con, ReglasBalance::formatoF01(), 5, '2026-01-01', '2026-06-30');

        $this->assertSame([1060.0, 5.0], [$annex->totalOpeningBalance, $annex->totalDebits]);
        $this->assertSame([1030.0, 5.0], [$f01->totalOpeningBalance, $f01->totalDebits]);
    }

    public function test_the_annex_adds_the_opening_voucher_twice_when_nothing_comes_before(): void
    {
        $con = $this->ledger();
        $this->voucher($con, 1, 102, '2018-01-01', [['110501001', 1000, 0]]);

        $this->assertSame(2000.0, $this->calculate($con, ReglasBalance::anexo6(), 5, '2018-01-01', '2018-06-31')->totalOpeningBalance);
    }

    public function test_closing_vouchers_and_type_19_count_as_each_page_did(): void
    {
        $con = $this->ledger();
        $this->voucher($con, 1, 13, '2026-02-01', [['110501001', 7, 0]]);
        $this->voucher($con, 1, 19, '2026-02-01', [['110501001', 100, 0]]);

        $this->assertSame(100.0, $this->calculate($con, ReglasBalance::anexo6(), 5, '2026-01-01', '2026-06-31')->totalDebits);
        $this->assertSame(7.0, $this->calculate($con, ReglasBalance::formatoF01(), 5, '2026-01-01', '2026-06-30')->totalDebits);
    }

    public function test_the_f01_leaves_other_entities_out_of_the_opening_balance_only(): void
    {
        $con = $this->ledger();
        $con->query("INSERT INTO centrocosto VALUES ('07', 'N')");
        $this->voucher($con, 1, 6, '2025-02-01', [['110501001', 30, 0, '07']]);
        $this->voucher($con, 2, 6, '2026-02-01', [['110501001', 4, 0, '07']]);

        $f01 = $this->calculate($con, ReglasBalance::formatoF01(), 5, '2026-01-01', '2026-06-30');
        $annex = $this->calculate($con, ReglasBalance::anexo6(), 5, '2026-01-01', '2026-06-31');

        $this->assertSame([0.0, 4.0], [$f01->totalOpeningBalance, $f01->totalDebits]);
        $this->assertSame([60.0, 4.0], [$annex->totalOpeningBalance, $annex->totalDebits]);
    }

    public function test_the_ledgers_are_added_up_into_every_level_and_names_lose_commas_and_length(): void
    {
        $con = $this->ledger();
        $con->query("UPDATE cuentasnicsp SET nombre = CONCAT('CAJA, ', REPEAT('X', 120)) WHERE cuenta = '110501'");
        $this->voucher($con, 1, 6, '2026-02-01', [['110501001', 4, 0], ['240101001', 0, 4]]);

        $lines = $this->calculate($con, ReglasBalance::formatoF01(), 4, '2026-01-01', '2026-06-30', ledgers: 2, withoutCommas: true)->lines;

        $this->assertSame(['1', '11', '1105', '110501', '2', '24', '2401', '240101'], array_map(static fn (BalancePruebaLine $line): string => $line->accountCode, $lines));
        $this->assertSame([8.0, 8.0], [$lines[0]->debits, $lines[0]->closingBalance]);
        $this->assertSame('CAJA '.str_repeat('X', 95), $lines[3]->accountName);
    }

    public function test_an_account_posted_above_the_reports_level_counts_twice(): void
    {
        $con = $this->ledger();
        $this->voucher($con, 1, 6, '2026-02-01', [['1105', 10, 0]]);

        $lines = $this->calculate($con, ReglasBalance::formatoF01(), 4, '2026-01-01', '2026-06-30')->lines;

        $this->assertSame(['1105', 20.0], [$lines[2]->accountCode, $lines[2]->debits]);
    }

    private function ledger(): mysqli
    {
        $con = $this->contraloriaDatabase();
        $con->query("INSERT INTO cuentas VALUES ('110501', 'Auxiliar', 'S')");
        $con->query("INSERT INTO cuentasnicsp (cuenta, nombre) VALUES ('1', 'ACTIVOS'), ('110501', 'CAJA'), ('110501001', 'CAJA PRINCIPAL')");

        return $con;
    }

    private function calculate(mysqli $con, ReglasBalance $rules, int $level, string $from, string $to, int $ledgers = 1, bool $withoutCommas = false): BalancePruebaResult
    {
        return (new BalanceContraloria($con))->calculate($rules, $level, $from, $to, '1', '9999999999999', array_fill(0, $ledgers, $con), $withoutCommas);
    }
}
