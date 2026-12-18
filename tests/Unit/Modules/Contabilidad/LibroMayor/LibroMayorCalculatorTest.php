<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\LibroMayor\LibroMayorCalculator;
use Modules\Contabilidad\LibroMayor\LibroMayorCriteria;
use Modules\Contabilidad\LibroMayor\LibroMayorLine;
use Modules\Contabilidad\LibroMayor\LibroMayorResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-mayorybalance.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class LibroMayorCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string TAX = '410507001';

    public function test_it_keeps_the_opening_debits_and_credits_apart_and_rolls_the_accounts_up(): void
    {
        $result = $this->calculate(new LibroMayorCriteria(5, 2026, 3));

        $this->assertSame([
            ['1', 'ACTIVOS', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0],
            ['11', 'EFECTIVO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0],
            ['1110', 'DEPOSITOS', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0],
            ['111005', 'CUENTA CORRIENTE', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0],
            [self::BANK, 'BANCO UNO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0],
            ['4', 'INGRESOS', 0.0, 1300.0, 0.0, 400.0, 0.0, 1700.0],
            ['41', 'INGRESOS FISCALES', 0.0, 1300.0, 0.0, 400.0, 0.0, 1700.0],
            ['4105', 'IMPUESTOS', 0.0, 1300.0, 0.0, 400.0, 0.0, 1700.0],
            ['410507', 'PREDIAL', 0.0, 1300.0, 0.0, 400.0, 0.0, 1700.0],
            [self::TAX, 'PREDIAL UNIFICADO', 0.0, 1300.0, 0.0, 400.0, 0.0, 1700.0],
        ], $this->rows($result));
    }

    public function test_an_account_with_debits_and_credits_in_its_opening_shows_both(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 9, '2026-02-15', [[self::BANK, 0, 100]]);

        $bank = $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK);

        $this->assertSame([1300.0, 100.0, 1600.0, 0.0], [$bank->openingDebits, $bank->openingCredits, $bank->closingDebit, $bank->closingCredit]);
    }

    public function test_the_totals_add_only_the_accounts_at_the_report_level(): void
    {
        $result = $this->calculate(new LibroMayorCriteria(2, 2026, 3));

        $this->assertSame(['1', '11', '4', '41'], array_column($this->rows($result), 0));
        $this->assertSame([false, true, false, true], array_map(fn (LibroMayorLine $line): bool => $line->isReportLevel, $result->lines));
        $this->assertSame(
            ['opening_debits' => 1300.0, 'opening_credits' => 1300.0, 'debits' => 400.0, 'credits' => 400.0, 'closing_debit' => 1700.0, 'closing_credit' => 1700.0],
            $result->totals,
        );
    }

    public function test_the_closing_vouchers_count_only_with_cierre(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2026-03-31', [[self::BANK, 50, 0]]);

        $this->assertSame(400.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK)->debits);
        $this->assertSame(450.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3, includeClosing: true), $con), self::BANK)->debits);
    }

    public function test_the_earlier_movements_include_the_closing_and_consolidation_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::BANK, 20, 0]]);
        $this->voucher($con, 19, 1, '2026-02-01', [[self::BANK, 30, 0]]);
        $this->voucher($con, 19, 2, '2026-03-05', [[self::BANK, 40, 0]]);

        $bank = $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK);

        $this->assertSame([1350.0, 440.0], [$bank->openingDebits, $bank->debits]);
    }

    public function test_the_opening_and_reserved_voucher_types_never_count_as_movements(): void
    {
        $con = $this->database();
        foreach ([7, 100, 101, 103, 104] as $number => $type) {
            $this->voucher($con, $type, $number + 1, '2026-02-01', [[self::BANK, 10, 0]]);
            $this->voucher($con, $type, $number + 1, '2026-03-02', [[self::BANK, 10, 0]]);
        }

        $bank = $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK);

        $this->assertSame([1300.0, 400.0], [$bank->openingDebits, $bank->debits]);
    }

    public function test_the_opening_vouchers_count_whatever_their_date(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 2, '2026-12-31', [[self::BANK, 5, 0]]);

        $this->assertSame(1305.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK)->openingDebits);
    }

    public function test_without_type_102_the_opening_vouchers_are_type_7(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tipo_comprobante WHERE codigo = 102');
        $this->voucher($con, 7, 1, '2018-01-01', [[self::BANK, 70, 0]]);

        $this->assertSame(370.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK)->openingDebits);
    }

    public function test_the_other_entities_cost_centers_count_only_in_the_opening_vouchers_unless_consolidated(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 2, '2018-01-01', [[self::BANK, 1, 0, '05']]);
        $this->voucher($con, 5, 10, '2026-02-01', [[self::BANK, 2, 0, '05']]);
        $this->voucher($con, 5, 11, '2026-03-02', [[self::BANK, 4, 0, '05']]);

        $own = $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con), self::BANK);
        $consolidated = $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3, '02', consolidated: true), $con), self::BANK);

        $this->assertSame([1301.0, 400.0], [$own->openingDebits, $own->debits]);
        $this->assertSame([1303.0, 404.0], [$consolidated->openingDebits, $consolidated->debits]);
    }

    public function test_the_cost_center_matches_anywhere_in_the_line_cost_center(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 10, '2026-03-02', [[self::BANK, 7, 0, '12']]);

        $this->assertSame(157.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3, '2'), $con), self::BANK)->debits);
        $this->assertSame(150.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3, '02'), $con), self::BANK)->debits);
    }

    public function test_before_2018_only_the_opening_vouchers_make_the_opening_balance(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 10, '2017-12-15', [[self::BANK, 9, 0]]);

        $bank = $this->line($this->calculate(new LibroMayorCriteria(5, 2018, 1), $con), self::BANK);

        $this->assertSame([1000.0, 0.0], [$bank->openingDebits, $bank->debits]);
    }

    public function test_an_account_outside_the_chart_shows_only_with_an_opening_balance_and_movements(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 10, '2026-03-02', [['111005002', 8, 0]]);
        $this->voucher($con, 5, 11, '2026-03-02', [['111005003', 6, 0]]);
        $this->voucher($con, 5, 12, '2026-02-02', [['111005003', 3, 0]]);

        $result = $this->calculate(new LibroMayorCriteria(5, 2026, 3), $con);

        $codes = array_column($this->rows($result), 0);
        $this->assertNotContains('111005002', $codes);
        $this->assertSame([3.0, 6.0, ''], [$this->line($result, '111005003')->openingDebits, $this->line($result, '111005003')->debits, $this->line($result, '111005003')->accountName]);
        $this->assertSame([1303.0, 414.0], [$this->line($result, '111005')->openingDebits, $this->line($result, '111005')->debits]);
    }

    public function test_an_account_without_amounts_is_left_out(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentasnicsp VALUES ('111005009', 'SIN MOVIMIENTO', '', '', '', 'Auxiliar', 'S')");

        $this->assertNotContains('111005009', array_column($this->rows($this->calculate(new LibroMayorCriteria(5, 2026, 3), $con)), 0));
    }

    public function test_an_account_whose_name_has_an_apostrophe_is_left_out_and_names_are_cut_to_100_characters(): void
    {
        $con = $this->database();
        $con->query("UPDATE cuentasnicsp SET nombre = 'BANCO D''ORO' WHERE cuenta = '".self::BANK."'");
        $con->query("UPDATE cuentasnicsp SET nombre = '".str_repeat('Á', 120)."' WHERE cuenta = '".self::TAX."'");

        $result = $this->calculate(new LibroMayorCriteria(5, 2026, 3), $con);

        $this->assertNotContains(self::BANK, array_column($this->rows($result), 0));
        $this->assertSame(str_repeat('Á', 100), $this->line($result, self::TAX)->accountName);
    }

    public function test_annulled_vouchers_do_not_count(): void
    {
        $this->assertSame(400.0, $this->line($this->calculate(new LibroMayorCriteria(5, 2026, 3)), self::BANK)->debits);
    }

    public function test_it_reads_the_active_levels(): void
    {
        $this->assertSame([1 => 1, 2 => 2, 3 => 4, 4 => 6, 5 => 9], $this->libroMayor($this->database())->levels());
    }

    private function calculate(LibroMayorCriteria $criteria, ?mysqli $con = null): LibroMayorResult
    {
        return $this->libroMayor($con ?? $this->database())->calculate($criteria);
    }

    private function libroMayor(mysqli $con): LibroMayorCalculator
    {
        return new LibroMayorCalculator($this->throwawayConnection(), new BalancePruebaCalculator($con));
    }

    private function line(LibroMayorResult $result, string $code): LibroMayorLine
    {
        foreach ($result->lines as $line) {
            if ($line->accountCode === $code) {
                return $line;
            }
        }
        $this->fail("No line for {$code}");
    }

    /**
     * @return list<list<float|string>>
     */
    private function rows(LibroMayorResult $result): array
    {
        return array_map(fn (LibroMayorLine $line): array => [
            $line->accountCode, $line->accountName, $line->openingDebits, $line->openingCredits,
            $line->debits, $line->credits, $line->closingDebit, $line->closingCredit,
        ], $result->lines);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string}>  $lines  account, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '', ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[3] ?? '01';
            $year = substr($date, 0, 4);
            $statement->bind_param('sssddsii', $idComp, $line[0], $costCenter, $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * A small chart of accounts with an opening voucher (2018), a February
     * receipt, a March receipt split by cost center and an annulled one.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE nivelesctas (id_nivel INT, digitos INT, estado VARCHAR(1), nombre VARCHAR(20), posiciones INT)');
        $con->query("INSERT INTO nivelesctas VALUES (1, 1, 'S', '', 1), (2, 1, 'S', '', 2), (3, 2, 'S', '', 4), (4, 2, 'S', '', 6), (5, 3, 'S', '', 9), (6, 3, 'N', '', 12)");
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) PRIMARY KEY, nombre VARCHAR(400), naturaleza VARCHAR(10), centrocosto VARCHAR(1), tercero VARCHAR(1), tipo VARCHAR(10), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES
            ('1', 'ACTIVOS', '', '', '', 'Mayor', 'S'), ('11', 'EFECTIVO', '', '', '', 'Mayor', 'S'), ('1110', 'DEPOSITOS', '', '', '', 'Mayor', 'S'),
            ('111005', 'CUENTA CORRIENTE', '', '', '', 'Mayor', 'S'), ('".self::BANK."', 'BANCO UNO', '', '', '', 'Auxiliar', 'S'),
            ('4', 'INGRESOS', '', '', '', 'Mayor', 'S'), ('41', 'INGRESOS FISCALES', '', '', '', 'Mayor', 'S'), ('4105', 'IMPUESTOS', '', '', '', 'Mayor', 'S'),
            ('410507', 'PREDIAL', '', '', '', 'Mayor', 'S'), ('".self::TAX."', 'PREDIAL UNIFICADO', '', '', '', 'Auxiliar', 'S')");
        $con->query('CREATE TABLE tipo_comprobante (codigo VARCHAR(4), nombre VARCHAR(50))');
        $con->query("INSERT INTO tipo_comprobante VALUES ('5', 'Recibo'), ('13', 'Cierre'), ('102', 'Saldo inicial')");
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2), nombre VARCHAR(50), estado VARCHAR(1), entidad VARCHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'Central', 'S', 'S'), ('02', 'Salud', 'S', 'S'), ('05', 'Concejo', 'S', 'N')");

        $this->voucher($con, 102, 1, '2018-01-01', [[self::BANK, 1000, 0], [self::TAX, 0, 1000]]);
        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0], [self::TAX, 0, 300]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0], [self::TAX, 0, 250]]);
        $this->voucher($con, 5, 3, '2026-03-11', [[self::BANK, 150, 0, '02'], [self::TAX, 0, 150, '02']]);
        $this->voucher($con, 5, 4, '2026-03-12', [[self::BANK, 999, 0], [self::TAX, 0, 999]], '0');

        return $con;
    }
}
