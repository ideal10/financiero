<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePrueba;

use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCriteria;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-balancepruebanicsp.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class BalancePruebaCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_the_active_levels(): void
    {
        $this->assertSame([1 => 1, 2 => 2, 3 => 4, 4 => 6, 5 => 9], (new BalancePruebaCalculator($this->database()))->levels());
    }

    public function test_it_adds_the_opening_balance_and_the_period_and_rolls_the_accounts_up(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'));

        $this->assertSame([
            ['1', 'ACTIVOS', 1300.0, 400.0, 0.0, 1700.0],
            ['11', 'EFECTIVO', 1300.0, 400.0, 0.0, 1700.0],
            ['1110', 'DEPOSITOS', 1300.0, 400.0, 0.0, 1700.0],
            ['111005', 'CUENTA CORRIENTE', 1300.0, 400.0, 0.0, 1700.0],
            ['111005001', 'BANCO UNO', 1300.0, 400.0, 0.0, 1700.0],
            ['4', 'INGRESOS', -1300.0, 0.0, 400.0, -1700.0],
            ['41', 'INGRESOS FISCALES', -1300.0, 0.0, 400.0, -1700.0],
            ['4105', 'IMPUESTOS', -1300.0, 0.0, 400.0, -1700.0],
            ['410507', 'PREDIAL', -1300.0, 0.0, 400.0, -1700.0],
            ['410507001', 'PREDIAL UNIFICADO', -1300.0, 0.0, 400.0, -1700.0],
        ], $this->rows($result));
        $this->assertSame([0.0, 400.0, 400.0, 0.0], [$result->totalOpeningBalance, $result->totalDebits, $result->totalCredits, $result->totalClosingBalance]);
    }

    public function test_the_totals_add_only_the_lines_at_the_report_level(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(2, '2026-03-01', '2026-03-31'));

        $this->assertSame(['1', '11', '4', '41'], array_column($this->rows($result), 0));
        $this->assertSame([true, false], [$result->isDetail($result->lines[1]), $result->isDetail($result->lines[0])]);
        $this->assertSame(400.0, $result->totalDebits);
    }

    public function test_only_the_auxiliary_accounts_are_marked_as_having_a_ledger(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'));

        $auxiliary = array_column(array_filter($result->toArray()['lines'], fn (array $line): bool => $line['auxiliary']), 'code');

        $this->assertSame(['111005001', '410507001'], array_values($auxiliary));
    }

    public function test_the_opening_balance_counts_movements_only_from_2018(): void
    {
        $con = $this->database();
        $this->voucher($con, 1, 2017, '2017-06-01', [['111005001', 'x', 999, 0], ['410507001', 'x', 0, 999]]);

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);

        $this->assertSame(1300.0, $this->line($result, '111005001')->openingBalance);
    }

    public function test_the_opening_voucher_counts_whatever_its_date(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(5, '2017-01-01', '2017-12-31'));

        $this->assertSame([1000.0, 0.0], [$this->line($result, '111005001')->openingBalance, $this->line($result, '111005001')->debits]);
    }

    public function test_without_type_102_the_opening_voucher_is_type_7(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tipo_comprobante WHERE codigo = 102');
        $con->query('UPDATE comprobante_cab SET tipo_comp = 7 WHERE tipo_comp = 102');
        $con->query('UPDATE comprobante_det SET tipo_comp = 7 WHERE tipo_comp = 102');

        $this->assertSame(1300.0, $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->openingBalance);
    }

    public function test_closing_vouchers_count_only_when_asked(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2026-03-31', [['410507001', 'Cierre', 400, 0], ['111005001', 'Cierre', 0, 400]]);

        $this->assertSame(0.0, $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->credits);
        $this->assertSame(400.0, $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', includeClosing: true), $con), '111005001')->credits);
    }

    public function test_without_reversals_leaves_out_documents_reversed_in_the_period_from_the_period_only(): void
    {
        $con = $this->database();
        $this->voucher($con, 2005, 2, '2026-03-20', [['111005001', 'Reversión', 0, 300], ['410507001', 'Reversión', 300, 0]]);
        $this->voucher($con, 2005, 1, '2026-03-20', [['111005001', 'Reversión de un documento de febrero', 0, 300], ['410507001', 'x', 300, 0]]);

        $line = $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', withoutReversals: true), $con), '111005001');

        $this->assertSame([1300.0, 150.0, 0.0], [$line->openingBalance, $line->debits, $line->credits], 'The February document stays in the opening balance, its reversal leaves the period.');
        $this->assertSame([1300.0, 400.0, 600.0], [
            $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->openingBalance,
            $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->debits,
            $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->credits,
        ]);
    }

    public function test_cost_centers_of_other_entities_are_left_out_of_the_opening_balance_only(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 50, '2026-02-10', [['111005001', 'Concejo', 70, 0, '05'], ['410507001', 'Concejo', 0, 70, '05']]);
        $this->voucher($con, 5, 51, '2026-03-10', [['111005001', 'Concejo', 30, 0, '05'], ['410507001', 'Concejo', 0, 30, '05']]);

        $line = $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001');

        $this->assertSame([1300.0, 430.0], [$line->openingBalance, $line->debits]);
    }

    public function test_it_filters_by_cost_center_and_account_range(): void
    {
        $byCostCenter = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', costCenters: ['02']));
        $byRange = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', accountFrom: '4', accountTo: '5'));
        $sameEnds = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', accountFrom: '4', accountTo: '4'));

        $this->assertSame([0.0, 150.0], [$this->line($byCostCenter, '111005001')->openingBalance, $this->line($byCostCenter, '111005001')->debits]);
        $this->assertSame(['4', '41', '4105', '410507', '410507001'], array_column($this->rows($byRange), 0));
        $this->assertSame([], $sameEnds->lines, 'The ends are compared with the code at the report level, as the legacy screen did.');
        $this->assertSame(['1', '99999999999'], (new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', accountFrom: '4'))->accountRange());
    }

    public function test_only_lines_above_zero_count(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 60, '2026-03-12', [['111005001', 'Negativo', -50, 0], ['410507001', 'x', 0, -50]]);

        $this->assertSame(400.0, $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->debits);
    }

    public function test_an_account_outside_the_chart_shows_only_with_opening_balance_and_movements_but_always_adds_into_its_parents(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 70, '2026-03-15', [['1110050099', 'Fuera del catálogo', 25, 0], ['410507001', 'x', 0, 25]]);

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);

        $this->assertNull($this->line($result, '111005009'));
        $this->assertSame(425.0, $this->line($result, '111005')->debits);
        $this->assertSame(400.0, $result->totalDebits, 'The hidden account is not in the totals.');

        $this->voucher($con, 5, 71, '2025-05-15', [['1110050099', 'Saldo previo', 5, 0], ['410507001', 'x', 0, 5]]);
        $this->assertSame([5.0, 25.0], [$this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005009')?->openingBalance, $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005009')?->debits]);
    }

    public function test_computed_amounts_keep_14_significant_digits_as_the_legacy_table_did(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 80, '2025-07-01', [['111005001', 'x', 33568413.38499999, 0], ['410507001', 'x', 0, 33568413.38499999]]);

        $line = $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001');

        $this->assertSame(33569713.385, $line->openingBalance);
        $this->assertSame('33.569.713,39', number_format($line->openingBalance, 2, ',', '.'));
    }

    public function test_the_aggregate_adds_up_every_ledger(): void
    {
        $con = $this->database();

        $result = (new BalancePruebaCalculator($con))->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), [$con, $con], true);

        $this->assertSame([2600.0, 800.0], [$this->line($result, '111005001')->openingBalance, $this->line($result, '111005001')->debits]);
    }

    public function test_ledgers_that_open_their_own_connections_give_the_same_balance(): void
    {
        $con = $this->database();
        $criteria = new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', costCenters: ['01'], withoutReversals: true);
        $open = fn (): mysqli => new mysqli(
            (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
            (string) $this->database,
            (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
        );

        $calculator = new BalancePruebaCalculator($con);

        $this->assertEquals($calculator->calculate($criteria, [$con]), $calculator->calculate($criteria, [$open]));
        $this->assertEquals($calculator->calculate($criteria, [$con, $con], true), $calculator->calculate($criteria, [$open, $con], true));
    }

    public function test_account_names_are_cut_to_100_characters(): void
    {
        $con = $this->database();
        $con->query("UPDATE cuentasnicsp SET nombre = REPEAT('N', 150) WHERE cuenta = '111005001'");

        $this->assertSame(str_repeat('N', 100), $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), '111005001')->accountName);
    }

    public function test_the_exported_totals_keep_14_significant_digits(): void
    {
        $result = new BalancePruebaResult([], 9, 0.0, 156926706773.58499, 0.0, 0.0);

        $this->assertSame(156926706773.58, $result->exportedTotals()['debits']);
    }

    private function calculate(BalancePruebaCriteria $criteria, ?mysqli $con = null): BalancePruebaResult
    {
        $con ??= $this->database();

        return (new BalancePruebaCalculator($con))->calculate($criteria, [$con]);
    }

    private function line(BalancePruebaResult $result, string $code): ?BalancePruebaLine
    {
        foreach ($result->lines as $line) {
            if ($line->accountCode === $code) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @return list<array{0: string, 1: string, 2: float, 3: float, 4: float, 5: float}>
     */
    private function rows(BalancePruebaResult $result): array
    {
        return array_map(fn (BalancePruebaLine $line): array => [$line->accountCode, $line->accountName, $line->openingBalance, $line->debits, $line->credits, $line->closingBalance], $result->lines);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float|int, 3: float|int, 4?: string}>  $lines  account, detail, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '', ?, ?, '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[4] ?? '01';
            $year = substr($date, 0, 4);
            $statement->bind_param('ssssddsii', $idComp, $line[0], $costCenter, $line[1], $line[2], $line[3], $year, $type, $number);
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
            ('111005', 'CUENTA CORRIENTE', '', '', '', 'Mayor', 'S'), ('111005001', 'BANCO UNO', '', '', '', 'Auxiliar', 'S'),
            ('4', 'INGRESOS', '', '', '', 'Mayor', 'S'), ('41', 'INGRESOS FISCALES', '', '', '', 'Mayor', 'S'), ('4105', 'IMPUESTOS', '', '', '', 'Mayor', 'S'),
            ('410507', 'PREDIAL', '', '', '', 'Mayor', 'S'), ('410507001', 'PREDIAL UNIFICADO', '', '', '', 'Auxiliar', 'S')");
        $con->query('CREATE TABLE tipo_comprobante (codigo INT, nombre VARCHAR(50))');
        $con->query("INSERT INTO tipo_comprobante VALUES (5, 'Recibo'), (13, 'Cierre'), (102, 'Saldo inicial')");
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2), nombre VARCHAR(50), estado VARCHAR(1), entidad VARCHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'Central', 'S', 'S'), ('02', 'Salud', 'S', 'S'), ('05', 'Concejo', 'S', 'N')");

        $this->voucher($con, 102, 1, '2018-01-01', [['111005001', 'Saldo inicial', 1000, 0], ['410507001', 'Saldo inicial', 0, 1000]]);
        $this->voucher($con, 5, 1, '2026-02-10', [['111005001', 'Recibo', 300, 0], ['410507001', 'Recibo', 0, 300]]);
        $this->voucher($con, 5, 2, '2026-03-10', [['111005001', 'Recibo', 250, 0], ['410507001', 'Recibo', 0, 250]]);
        $this->voucher($con, 5, 3, '2026-03-11', [['111005001', 'Recibo salud', 150, 0, '02'], ['410507001', 'Recibo salud', 0, 150, '02']]);
        $this->voucher($con, 5, 4, '2026-03-12', [['111005001', 'Anulado', 999, 0], ['410507001', 'Anulado', 0, 999]], '0');

        return $con;
    }
}
