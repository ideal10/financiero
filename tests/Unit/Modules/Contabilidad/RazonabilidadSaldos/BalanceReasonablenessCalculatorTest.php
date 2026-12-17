<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\RazonabilidadSaldos;

use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessCalculator;
use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessCriteria;
use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessLine;
use Modules\Contabilidad\RazonabilidadSaldos\BalanceReasonablenessResult;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-razonabilidadsaldofinal.php as it ran on
 * PHP 7, quirks included; each quirk has its own test so a later fix is a
 * deliberate change.
 */
final class BalanceReasonablenessCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    private const string INCOME = '410507001';

    public function test_opening_balance_previous_movements_and_period_roll_up_into_every_level(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 1, '2025-01-01', [[self::BANK, 1000, 0], [self::SUPPLIERS, 0, 1000]]);
        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0], [self::INCOME, 0, 300]]);
        $this->voucher($con, 6, 1, '2026-03-10', [[self::SUPPLIERS, 200, 0], [self::BANK, 0, 200]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertSame([
            ['1', 'Activos', 1100.0, false, false],
            ['11', 'Efectivo', 1100.0, false, false],
            ['1110', 'Depósitos', 1100.0, false, false],
            ['111005', 'Cuenta corriente', 1100.0, false, false],
            [self::BANK, 'Banco uno', 1100.0, true, false],
            ['2', 'Pasivos', -800.0, false, false],
            ['24', 'Cuentas por pagar', -800.0, false, false],
            ['2401', 'Bienes y servicios', -800.0, false, false],
            ['240101', 'Nacionales', -800.0, false, false],
            [self::SUPPLIERS, 'Proveedor', -800.0, true, false],
            ['4', 'Ingresos', -300.0, false, false],
            ['41', 'Fiscales', -300.0, false, false],
            ['4105', 'Tributarios', -300.0, false, false],
            ['410507', 'Predial', -300.0, false, false],
            [self::INCOME, 'Predial unificado', -300.0, true, false],
        ], $this->rows($result));
        $this->assertSame(1300.0, $this->line($result, self::BANK)->openingBalance);
    }

    public function test_every_opening_voucher_counts_whatever_its_date(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 1, '2018-01-01', [[self::BANK, 1000, 0]]);
        $this->voucher($con, 102, 2, '2030-01-01', [[self::BANK, 500, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2017-01-01', '2017-12-31'), $con);

        $this->assertSame(1500.0, $this->line($result, self::BANK)->closingBalance);
    }

    public function test_without_the_nicsp_opening_type_the_opening_vouchers_are_type_7(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM tipo_comprobante WHERE codigo = '102'");
        $this->voucher($con, 102, 1, '2025-01-01', [[self::BANK, 1000, 0]]);
        $this->voucher($con, 7, 1, '2013-01-01', [[self::BANK, 40, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2017-01-01', '2017-12-31'), $con);

        $this->assertSame(40.0, $this->line($result, self::BANK)->closingBalance);
    }

    public function test_the_movements_before_the_period_count_only_from_2018(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2017-12-31', [[self::BANK, 70, 0]]);
        $this->voucher($con, 5, 2, '2018-01-01', [[self::BANK, 30, 0]]);

        $this->assertSame(30.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2019-01-01', '2019-12-31'), $con), self::BANK)->closingBalance);
        $this->assertSame(30.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2018-01-02', '2018-01-31'), $con), self::BANK)->closingBalance);
    }

    public function test_the_closing_adjustment_and_annulled_vouchers_do_not_count(): void
    {
        $con = $this->database();
        foreach ([7, 100, 101, 103, 104] as $number => $type) {
            $this->voucher($con, $type, $number + 1, '2026-03-05', [[self::BANK, 10, 0]]);
        }
        $this->voucher($con, 5, 9, '2026-03-05', [[self::BANK, 999, 0]], '0');
        $this->voucher($con, 5, 10, '2026-03-05', [[self::BANK, 1, 0]]);

        $this->assertSame(1.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), self::BANK)->closingBalance);
    }

    public function test_a_cost_center_keeps_only_its_lines(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 10, 0, '01'], [self::BANK, 5, 0, '02']]);

        $this->assertSame(5.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31', '02'), $con), self::BANK)->closingBalance);
        $this->assertSame(15.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), self::BANK)->closingBalance);
    }

    public function test_detail_accounts_against_their_nature_need_review(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 0, 0.11], [self::SUPPLIERS, 0.2, 0], [self::INCOME, 0.1, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertTrue($this->line($result, self::BANK)->needsReview);
        $this->assertTrue($this->line($result, self::SUPPLIERS)->needsReview);
        $this->assertFalse($this->line($result, self::INCOME)->needsReview, 'within the 0.1 margin');
        $this->assertFalse($this->line($result, '111005')->needsReview, 'parents are not checked');
    }

    public function test_a_balance_that_follows_the_nature_or_a_nature_in_other_case_needs_no_review(): void
    {
        $con = $this->database();
        $con->query("UPDATE cuentasnicsp SET naturaleza = 'Credito' WHERE cuenta = '".self::SUPPLIERS."'");
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 50, 0], [self::SUPPLIERS, 50, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertFalse($this->line($result, self::BANK)->needsReview);
        $this->assertFalse($this->line($result, self::SUPPLIERS)->needsReview);
    }

    public function test_a_voucher_account_as_long_as_a_level_is_added_into_itself(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2026-03-05', [['11', 100, 0], [self::BANK, 50, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertSame(150.0, $this->line($result, '1')->closingBalance);
        $this->assertSame(250.0, $this->line($result, '11')->closingBalance);
        $this->assertSame(50.0, $this->line($result, '1110')->closingBalance);
    }

    public function test_an_account_of_the_old_chart_comes_first_and_is_added_twice_into_such_an_account(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentas (cuenta, nombre, tipo, naturaleza, estado) VALUES ('".self::BANK."', 'BANCO', 'Auxiliar', 'DEBITO', 'S')");
        $this->voucher($con, 5, 1, '2026-03-05', [['11', 100, 0], [self::BANK, 50, 0]]);

        $this->assertSame(300.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), '11')->closingBalance);
    }

    public function test_an_account_shorter_than_the_detail_level_shows_as_a_parent(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2026-03-05', [['11100500', 0, 10]]);

        $line = $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), '11100500');

        $this->assertFalse($line->isDetail);
        $this->assertFalse($line->needsReview);
    }

    public function test_an_account_whose_name_breaks_the_legacy_insert_does_not_show(): void
    {
        $con = $this->database();
        $con->query("UPDATE cuentasnicsp SET nombre = 'Banco d''Occidente' WHERE cuenta = '".self::BANK."'");
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 10, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertNull($this->find($result, self::BANK));
        $this->assertSame(10.0, $this->line($result, '111005')->closingBalance);
    }

    public function test_names_are_cut_to_100_characters_and_read_as_sql_text(): void
    {
        $con = $this->database();
        $con->query("UPDATE cuentasnicsp SET nombre = '".str_repeat('a', 98)."ñbc' WHERE cuenta = '".self::BANK."'");
        $con->query("UPDATE cuentasnicsp SET nombre = 'Cuenta\\\\\\\\corriente' WHERE cuenta = '111005'");
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 10, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertSame(str_repeat('a', 98).'ñb', $this->line($result, self::BANK)->name);
        $this->assertSame('Cuenta\\corriente', $this->line($result, '111005')->name);
    }

    public function test_the_name_comes_from_the_last_nicsp_row_and_the_nature_from_the_first(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentasnicsp (cuenta, nombre, naturaleza) VALUES ('".self::BANK."', 'Banco repetido', 'CREDITO')");
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 0, 10]]);

        $line = $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), self::BANK);

        $this->assertSame('Banco repetido', $line->name);
        $this->assertTrue($line->needsReview);
    }

    public function test_an_opening_balance_whose_only_date_is_null_does_not_show(): void
    {
        $con = $this->database();
        $con->query('ALTER TABLE comprobante_cab MODIFY fecha DATE NULL');
        $this->voucher($con, 102, 1, '2025-01-01', [[self::BANK, 10, 0]]);
        $con->query('UPDATE comprobante_cab SET fecha = NULL');

        $result = $this->calculate(new BalanceReasonablenessCriteria('2017-01-01', '2017-12-31'), $con);

        $this->assertNull($this->find($result, self::BANK));
        $this->assertSame(10.0, $this->line($result, '111005')->closingBalance);
    }

    public function test_amounts_keep_14_significant_digits(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 123456789012.345, 0]]);

        $this->assertSame(123456789012.35, $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), self::BANK)->closingBalance);
    }

    public function test_the_chip_balance_is_the_one_of_a_blank_quarter_and_fiscal_year(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentasaldos (cuenta, nommbre, saldofinal, vigencia, trimestre) VALUES ('111005', '', '700', 2025, 4), ('111005', '', '900', 0, 0)");
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 10, 0]]);

        $result = $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con);

        $this->assertSame('900', $this->line($result, '111005')->chipBalance);
        $this->assertNull($this->line($result, self::BANK)->chipBalance);
    }

    public function test_an_entity_without_the_old_chart_still_gets_its_report(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE cuentas');
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 10, 0]]);

        $this->assertSame(10.0, $this->line($this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con), self::BANK)->closingBalance);
    }

    public function test_an_entity_with_fewer_than_five_levels_gets_an_empty_report(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM nivelesctas WHERE id_nivel = 5');
        $this->voucher($con, 5, 1, '2026-03-05', [[self::BANK, 10, 0]]);

        $this->assertSame([], $this->calculate(new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31'), $con)->lines);
    }

    public function test_sql_string_value_reads_escapes_and_fails_on_a_lone_quote(): void
    {
        $this->assertSame("a'b", BalanceReasonablenessCalculator::sqlStringValue("a''b"));
        $this->assertSame("a'b\n\\%", BalanceReasonablenessCalculator::sqlStringValue("a\\'b\\n\\%"));
        $this->assertNull(BalanceReasonablenessCalculator::sqlStringValue("d'Occidente"));
        $this->assertNull(BalanceReasonablenessCalculator::sqlStringValue('ends with \\'));
    }

    public function test_the_criteria_need_y_m_d_dates_and_a_cost_center_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BalanceReasonablenessCriteria('2026-03-01', '2026-03-31', "01' OR '1");
    }

    private function calculate(BalanceReasonablenessCriteria $criteria, mysqli $con): BalanceReasonablenessResult
    {
        return (new BalanceReasonablenessCalculator($con))->calculate($criteria);
    }

    /**
     * @return list<array{0: string, 1: string, 2: float, 3: bool, 4: bool}>
     */
    private function rows(BalanceReasonablenessResult $result): array
    {
        return array_map(
            fn (BalanceReasonablenessLine $line): array => [$line->account, $line->name, $line->closingBalance, $line->isDetail, $line->needsReview],
            $result->lines,
        );
    }

    private function find(BalanceReasonablenessResult $result, string $account): ?BalanceReasonablenessLine
    {
        foreach ($result->lines as $line) {
            if ($line->account === $account) {
                return $line;
            }
        }

        return null;
    }

    private function line(BalanceReasonablenessResult $result, string $account): BalanceReasonablenessLine
    {
        $line = $this->find($result, $account);
        $this->assertNotNull($line, "No line for {$account}");

        return $line;
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string}>  $lines  account, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, '', 0, 0, 0, 0, ?)");
        $statement->bind_param('iiss', $number, $type, $date, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[3] ?? '01';
            $year = substr($date, 0, 4);
            $statement->bind_param('sssddsii', $idComp, $line[0], $costCenter, $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * The five account levels (1, 2, 4, 6 and 9 digits), the voucher types,
     * an empty old chart, the NICSP accounts and an empty CHIP table.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE nivelesctas (id_nivel INT, digitos INT, estado VARCHAR(1), nombre VARCHAR(50), posiciones INT)');
        $con->query("INSERT INTO nivelesctas VALUES (1, 1, 'S', '0', 1), (2, 1, 'S', '0', 2), (3, 2, 'S', '0', 4), (4, 2, 'S', '0', 6), (5, 3, 'S', '0', 9), (6, 2, 'N', '0', 11)");
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Inicial', 'S', '7', 'S', '5', 0), (2, 'Inicial NICSP', 'S', '102', 'S', '5', 0)");
        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(20), naturaleza VARCHAR(10), estado VARCHAR(1))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), naturaleza VARCHAR(10), id INT AUTO_INCREMENT PRIMARY KEY)');
        $con->query("INSERT INTO cuentasnicsp (cuenta, nombre, naturaleza) VALUES
            ('1', 'Activos', 'DEBITO'), ('11', 'Efectivo', 'DEBITO'), ('1110', 'Depósitos', 'DEBITO'), ('111005', 'Cuenta corriente', 'DEBITO'), ('111005001', 'Banco uno', 'DEBITO'),
            ('2', 'Pasivos', 'CREDITO'), ('24', 'Cuentas por pagar', 'CREDITO'), ('2401', 'Bienes y servicios', 'CREDITO'), ('240101', 'Nacionales', 'CREDITO'), ('240101001', 'Proveedor', 'CREDITO'),
            ('4', 'Ingresos', 'CREDITO'), ('41', 'Fiscales', 'CREDITO'), ('4105', 'Tributarios', 'CREDITO'), ('410507', 'Predial', 'CREDITO'), ('410507001', 'Predial unificado', 'CREDITO')");
        $con->query('CREATE TABLE cuentasaldos (cuenta VARCHAR(20), nommbre VARCHAR(400), saldofinal VARCHAR(20), vigencia INT, trimestre INT, id DOUBLE)');

        return $con;
    }
}
