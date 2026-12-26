<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierreResultados;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CierreResultados\SaldoCierreResultados;
use Modules\Contabilidad\CierreResultados\CierreResultadosCalculator;
use Modules\Contabilidad\CierreResultados\CierreResultadosCriteria;
use Modules\Contabilidad\CierreResultados\CierreResultadosLine;
use Modules\Contabilidad\CierreResultados\CierreResultadosResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-cierreresultados.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class CierreResultadosCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string NIT = '800100200';

    private const string CLOSING = '590501001';

    private const string SURPLUS = '311001001';

    private const string DEFICIT = '311002001';

    private const string TAX_INCOME = '410507001';

    private const string SALARIES = '510101001';

    public function test_the_closing_debits_each_credit_balance_and_credits_each_debit_balance_against_the_closing_account(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 0, 1000, '01', '1001'], ['111005001', 1000, 0, '01', '1001']]);
        $this->voucher($con, 6, 1, '2025-04-10', [[self::SALARIES, 300, 0, '01', '2002'], ['111005001', 0, 300, '01', '2002']]);

        $result = $this->closing($con);

        $this->assertSame([
            [self::TAX_INCOME, 'Predial', '1001', 0.0, 1000.0, -1000.0],
            [self::SALARIES, 'Sueldos', '2002', 300.0, 0.0, 300.0],
        ], $this->balances($result));
        $this->assertSame([
            [self::TAX_INCOME, '1001', '01', 1000.0, 0.0],
            [self::CLOSING, self::NIT, '01', 0.0, 1000.0],
            [self::CLOSING, self::NIT, '01', 300.0, 0.0],
            [self::SALARIES, '', '01', 0.0, 300.0],
        ], $this->lines($result));
        $this->assertSame(['debits' => 300.0, 'credits' => 1000.0, 'balance' => -700.0], $result->totals);
    }

    public function test_the_closing_groups_by_account_and_third_party(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 0, 100, '01', '1001'], [self::TAX_INCOME, 0, 50, '01', '1001'], [self::TAX_INCOME, 0, 20, '01', '3003']]);

        $this->assertSame([
            [self::TAX_INCOME, 'Predial', '1001', 0.0, 150.0, -150.0],
            [self::TAX_INCOME, 'Predial', '3003', 0.0, 20.0, -20.0],
        ], $this->balances($this->closing($con)));
    }

    public function test_the_closing_leaves_out_closing_vouchers_annulled_vouchers_and_other_years(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::TAX_INCOME, 500, 0, '01', '1001']]);
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 0, 70, '01', '1001']], '0');
        $this->voucher($con, 5, 2, '2024-12-31', [[self::TAX_INCOME, 0, 80, '01', '1001']]);
        $this->voucher($con, 5, 3, '2026-01-01', [[self::TAX_INCOME, 0, 90, '01', '1001']]);

        $this->assertSame([], $this->closing($con)->balances);
    }

    public function test_the_results_accounts_are_compared_as_text_from_4_to_699999999999999999(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [
            ['399999999', 0, 1, '01', '1001'],
            ['4', 0, 2, '01', '1001'],
            [self::CLOSING, 0, 3, '01', '1001'],
            ['6999999999', 0, 4, '01', '1001'],
            ['7', 0, 5, '01', '1001'],
        ]);

        $this->assertSame(['4', self::CLOSING, '6999999999'], array_map(fn (SaldoCierreResultados $balance): string => $balance->account, $this->closing($con)->balances));
    }

    public function test_the_closing_account_itself_is_closed_against_itself(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::CLOSING, 40, 0, '01', '1001']]);

        $this->assertSame([
            [self::CLOSING, self::NIT, '01', 40.0, 0.0],
            [self::CLOSING, '', '01', 0.0, 40.0],
        ], $this->lines($this->closing($con)));
    }

    public function test_a_group_with_no_balance_is_listed_and_added_up_but_gives_no_lines(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 100, 0, '01', '1001'], [self::TAX_INCOME, 0, 100, '01', '1001']]);

        $result = $this->closing($con);

        $this->assertCount(1, $result->balances);
        $this->assertSame([], $result->lines);
        $this->assertSame(['debits' => 100.0, 'credits' => 100.0, 'balance' => 0.0], $result->totals);
    }

    public function test_the_cost_center_is_matched_with_like_leaving_out_the_other_entities(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO centrocosto VALUES ('1', 'Uno', 'S', 'S', ''), ('10', 'Otra entidad', 'N', 'N', '')");
        $this->voucher($con, 5, 1, '2025-03-10', [
            [self::TAX_INCOME, 0, 1, '1', '1001'],
            [self::TAX_INCOME, 0, 2, '01', '1002'],
            [self::TAX_INCOME, 0, 4, '10', '1003'],
            [self::TAX_INCOME, 0, 8, '02', '1004'],
        ]);

        $result = $this->closing($con, '1');

        $this->assertSame(['1001', '1002'], array_map(fn (SaldoCierreResultados $balance): string => $balance->thirdParty, $result->balances));
    }

    public function test_a_cost_center_of_another_entity_leaves_none_out(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO centrocosto VALUES ('1', 'Otra entidad', 'S', 'N', ''), ('10', 'Otra entidad 2', 'S', 'N', '')");
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 0, 1, '1', '1001'], [self::TAX_INCOME, 0, 4, '10', '1003']]);

        $result = $this->closing($con, '1');

        $this->assertSame(['1001', '1003'], array_map(fn (SaldoCierreResultados $balance): string => $balance->thirdParty, $result->balances));
    }

    public function test_the_amounts_go_to_the_lines_with_14_significant_digits(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 0.1, 0, '01', '1001'], [self::SALARIES, 0.2, 0, '01', '1001']]);

        $result = $this->closing($con);

        $this->assertSame(0.1 + 0.2, $result->balances[0]->balance);
        $this->assertSame([0.3, 0.3], [$result->lines[0]->debit, $result->lines[1]->credit]);
    }

    public function test_the_third_party_of_a_line_is_cut_to_30_characters(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 0, 10, '01', str_repeat('9', 35)]]);

        $this->assertSame(str_repeat('9', 30), $this->closing($con)->lines[0]->thirdParty);
    }

    public function test_the_transfer_moves_a_credit_balance_of_the_closing_account_to_surplus(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 300, 0, '01', self::NIT], [self::CLOSING, 0, 1000, '01', self::NIT]]);

        $result = $this->transfer($con);

        $this->assertSame([[self::CLOSING, 'Cierre', self::NIT, 300.0, 1000.0, -700.0]], $this->balances($result));
        $this->assertSame([
            [self::CLOSING, self::NIT, '01', 700.0, 0.0],
            [self::SURPLUS, self::NIT, '01', 0.0, 700.0],
        ], $this->lines($result));
        $this->assertNull($result->totals);
    }

    public function test_the_transfer_moves_a_debit_balance_of_the_closing_account_to_deficit(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 1000, 0, '01', self::NIT], [self::CLOSING, 0, 300, '01', self::NIT]]);

        $this->assertSame([
            [self::DEFICIT, self::NIT, '01', 700.0, 0.0],
            [self::CLOSING, self::NIT, '01', 0.0, 700.0],
        ], $this->lines($this->transfer($con)));
    }

    public function test_the_transfer_gives_one_group_per_third_party_all_with_the_entity_nit(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 0, 500, '01', self::NIT]]);
        $this->voucher($con, 5, 1, '2025-06-30', [[self::CLOSING, 0, 200, '01', '1001']]);

        $result = $this->transfer($con);

        $this->assertSame([self::NIT, self::NIT], array_map(fn (SaldoCierreResultados $balance): string => $balance->thirdParty, $result->balances));
        $this->assertEqualsCanonicalizing([500.0, 200.0], array_map(fn (CierreResultadosLine $line): float => $line->debit, array_values(array_filter($result->lines, fn (CierreResultadosLine $line): bool => $line->debit > 0))));
        $this->assertSame([self::NIT], array_values(array_unique(array_map(fn (CierreResultadosLine $line): string => $line->thirdParty, $result->lines))));
    }

    public function test_a_transfer_already_saved_leaves_nothing_to_transfer(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 0, 500, '01', self::NIT]]);
        $this->voucher($con, 13, 2, '2025-12-31', [[self::CLOSING, 500, 0, '01', self::NIT], [self::SURPLUS, 0, 500, '01', self::NIT]]);

        $result = $this->transfer($con);

        $this->assertSame([0.0], array_map(fn (SaldoCierreResultados $balance): float => $balance->balance, $result->balances));
        $this->assertSame([], $result->lines);
    }

    public function test_the_transfer_balance_is_rounded_to_three_decimals_and_the_shown_amounts_to_two(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 0, 10.12345, '01', self::NIT]]);

        $result = $this->transfer($con);

        $this->assertSame([10.12, -10.123], [$result->balances[0]->credits, $result->balances[0]->balance]);
        $this->assertSame(10.123, $result->lines[0]->debit);
    }

    public function test_the_transfer_does_not_leave_out_the_other_entities(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO centrocosto VALUES ('1', 'Uno', 'S', 'S', ''), ('10', 'Otra entidad', 'N', 'N', '')");
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 0, 5, '10', self::NIT]]);

        $this->assertCount(2, $this->transfer($con, '1')->lines);
    }

    public function test_the_settings_take_the_last_row_and_are_blank_when_missing(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO dominios (nombre_dominio, valor_inicial) VALUES ('CUENTA_EXCEDENTE', '311001999')");
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'CUENTA_DEFICIT'");

        $settings = (new CierreResultadosCalculator($this->throwawayConnection(), new LegacyNames($con)))->settings();

        $this->assertSame([self::CLOSING, '311001999', '', self::NIT], [$settings->closingAccount, $settings->surplusAccount, $settings->deficitAccount, $settings->entityNit]);
    }

    public function test_each_balance_carries_the_third_party_name(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::TAX_INCOME, 0, 10, '01', '1001'], [self::SALARIES, 5, 0, '01', '9999']]);
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CLOSING, 0, 5, '01', '1001']]);

        $names = fn (CierreResultadosResult $result): array => array_map(fn (SaldoCierreResultados $balance): string => $balance->thirdPartyName, $result->balances);

        $this->assertSame(['Ana Gómez', ''], $names($this->closing($con)));
        $this->assertSame(['Municipio'], $names($this->transfer($con)));
    }

    public function test_the_result_serializes_its_balances_lines_and_totals(): void
    {
        $result = new CierreResultadosResult(
            [new SaldoCierreResultados('4', 'Ingresos', '1001', 'Ana Gómez', 0.0, 5.0, -5.0)],
            [new CierreResultadosLine('4', '1001', '01', 5.0, 0.0)],
            ['debits' => 0.0, 'credits' => 5.0, 'balance' => -5.0],
        );

        $this->assertSame([
            'balances' => [['account' => '4', 'account_name' => 'Ingresos', 'third_party' => '1001', 'third_party_name' => 'Ana Gómez', 'debits' => 0.0, 'credits' => 5.0, 'balance' => -5.0]],
            'lines' => [['account' => '4', 'third_party' => '1001', 'cost_center' => '01', 'debit' => 5.0, 'credit' => 0.0]],
            'totals' => ['debits' => 0.0, 'credits' => 5.0, 'balance' => -5.0],
        ], $result->toArray());
    }

    private function closing(mysqli $con, string $costCenter = '01'): CierreResultadosResult
    {
        return (new CierreResultadosCalculator($this->throwawayConnection(), new LegacyNames($con)))->closing(new CierreResultadosCriteria('2025', $costCenter));
    }

    private function transfer(mysqli $con, string $costCenter = '01'): CierreResultadosResult
    {
        return (new CierreResultadosCalculator($this->throwawayConnection(), new LegacyNames($con)))->transfer(new CierreResultadosCriteria('2025', $costCenter));
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float}>
     */
    private function balances(CierreResultadosResult $result): array
    {
        return array_map(fn (SaldoCierreResultados $balance): array => [
            $balance->account, $balance->accountName, $balance->thirdParty, $balance->debits, $balance->credits, $balance->balance,
        ], $result->balances);
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float}>
     */
    private function lines(CierreResultadosResult $result): array
    {
        return array_map(fn (CierreResultadosLine $line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->debit, $line->credit], $result->lines);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3: string, 4: string}>  $lines  account, debit, credit, cost center, third party
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, '', 0, 0, 0, 0, ?)");
        $statement->bind_param('iiss', $number, $type, $date, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('ssssddsii', $idComp, $line[0], $line[4], $line[3], $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * The closing settings, the entity's cost center 01, another entity's
     * cost center 05 and the names of the accounts.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL, cuenta_patrimonio VARCHAR(20) NOT NULL)');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'Administración central', 'S', 'S', ''), ('05', 'Concejo', 'S', 'N', '')");
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100), tipo VARCHAR(100))');
        $con->query("INSERT INTO dominios (nombre_dominio, valor_inicial) VALUES ('CUENTA_CIERRE_EJERCICIO', '".self::CLOSING."'), ('CUENTA_EXCEDENTE', '".self::SURPLUS."'), ('CUENTA_DEFICIT', '".self::DEFICIT."')");
        $con->query('CREATE TABLE configbasica (nit VARCHAR(30) NOT NULL PRIMARY KEY)');
        $con->query("INSERT INTO configbasica VALUES ('".self::NIT."')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(30), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'Ana', '', 'Gómez', '', ''), ('".self::NIT."', '', '', '', '', 'Municipio')");
        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::TAX_INCOME."', 'Predial', 'Auxiliar'), ('".self::SALARIES."', 'Sueldos', 'Auxiliar'), ('".self::CLOSING."', 'Cierre', 'Auxiliar')");

        return $con;
    }
}
