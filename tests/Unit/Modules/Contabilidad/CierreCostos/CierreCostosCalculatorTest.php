<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierreCostos;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CierreCostos\SaldoCierreCostos;
use Modules\Contabilidad\CierreCostos\CierreCostosCalculator;
use Modules\Contabilidad\CierreCostos\CierreCostosCriteria;
use Modules\Contabilidad\CierreCostos\CierreCostosLine;
use Modules\Contabilidad\CierreCostos\CierreCostosResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-cierrecostos.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class CierreCostosCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string NIT = '800100200';

    private const string SALARIES = '750201001';

    private const string MATERIALS = '750202001';

    private const string CLOSING = '750295001';

    private const string TRANSFER = '636002001';

    public function test_the_closing_credits_each_debit_balance_and_debits_each_credit_balance_against_the_closing_account(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 1000, 0, '01', '1001'], ['111005001', 0, 1000, '01', '1001']]);
        $this->voucher($con, 6, 1, '2025-03-20', [[self::MATERIALS, 0, 300, '01', '2002'], ['111005001', 300, 0, '01', '2002']]);

        $result = $this->closing($con);

        $this->assertSame([
            [self::SALARIES, 'Sueldos', '1001', 1000.0, 0.0, 1000.0],
            [self::MATERIALS, 'Materiales', '2002', 0.0, 300.0, -300.0],
        ], $this->balances($result));
        $this->assertSame([
            [self::CLOSING, self::NIT, '01', 1000.0, 0.0],
            [self::SALARIES, '1001', '01', 0.0, 1000.0],
            [self::MATERIALS, '2002', '01', 300.0, 0.0],
            [self::CLOSING, self::NIT, '01', 0.0, 300.0],
        ], $this->lines($result));
        $this->assertSame(['debits' => 1000.0, 'credits' => 300.0, 'balance' => 700.0], $result->totals);
    }

    public function test_the_closing_groups_by_account_and_third_party(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 100, 0, '01', '1001'], [self::SALARIES, 50, 0, '01', '1001'], [self::SALARIES, 20, 0, '01', '3003']]);

        $this->assertSame([
            [self::SALARIES, 'Sueldos', '1001', 150.0, 0.0, 150.0],
            [self::SALARIES, 'Sueldos', '3003', 20.0, 0.0, 20.0],
        ], $this->balances($this->closing($con)));
    }

    public function test_only_the_chosen_month_counts(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-02-28', [[self::SALARIES, 1, 0, '01', '1001']]);
        $this->voucher($con, 5, 2, '2025-03-01', [[self::SALARIES, 2, 0, '01', '1001']]);
        $this->voucher($con, 5, 3, '2025-03-31', [[self::SALARIES, 4, 0, '01', '1001']]);
        $this->voucher($con, 5, 4, '2025-04-01', [[self::SALARIES, 8, 0, '01', '1001']]);

        $this->assertSame([6.0], array_map(fn (SaldoCierreCostos $balance): float => $balance->debits, $this->closing($con)->balances));
    }

    public function test_annulled_vouchers_are_left_out_but_closing_vouchers_count(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 70, 0, '01', '1001']], '0');
        $this->voucher($con, 31, 1, '2025-03-31', [[self::SALARIES, 0, 30, '01', '1001']]);

        $this->assertSame([[self::SALARIES, 'Sueldos', '1001', 0.0, 30.0, -30.0]], $this->balances($this->closing($con)));
    }

    public function test_a_month_already_closed_has_nothing_left_but_the_closing_account_against_itself(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 1000, 0, '01', '1001']]);
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 1000, 0, '01', self::NIT], [self::SALARIES, 0, 1000, '01', '1001']]);

        $result = $this->closing($con);

        $this->assertSame([[self::SALARIES, '1001', 0.0], [self::CLOSING, self::NIT, 1000.0]], array_map(fn (SaldoCierreCostos $balance): array => [$balance->account, $balance->thirdParty, $balance->balance], $result->balances));
        $this->assertSame([
            [self::CLOSING, self::NIT, '01', 1000.0, 0.0],
            [self::CLOSING, self::NIT, '01', 0.0, 1000.0],
        ], $this->lines($result));
    }

    public function test_each_parameter_row_closes_the_accounts_that_start_with_its_account(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO contparametroscierrecostos VALUES ('7503', '750395001', '636003001')");
        $this->voucher($con, 5, 1, '2025-03-10', [
            ['750', 1, 0, '01', '1001'],
            [self::SALARIES, 2, 0, '01', '1001'],
            ['750301001', 4, 0, '02', '1001'],
            ['7504', 8, 0, '01', '1001'],
        ]);

        $result = $this->closing($con);

        $this->assertSame([self::SALARIES, '750301001'], array_map(fn (SaldoCierreCostos $balance): string => $balance->account, $result->balances));
        $this->assertSame([self::CLOSING, '750395001'], [$result->lines[0]->account, $result->lines[2]->account]);
        $this->assertSame(['debits' => 6.0, 'credits' => 0.0, 'balance' => 6.0], $result->totals);
    }

    public function test_overlapping_parameter_rows_close_the_same_account_twice(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO contparametroscierrecostos VALUES ('750201', '750295001', '636002001')");
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 5, 0, '01', '1001']]);

        $result = $this->closing($con);

        $this->assertCount(2, $result->balances);
        $this->assertCount(4, $result->lines);
    }

    public function test_a_blank_account_to_close_closes_every_account(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM contparametroscierrecostos');
        $con->query("INSERT INTO contparametroscierrecostos VALUES ('', '750295001', '636002001')");
        $this->voucher($con, 5, 1, '2025-03-10', [['111005001', 5, 0, '01', '1001'], ['410507001', 0, 5, '01', '1001']]);

        $this->assertSame(['111005001', '410507001'], array_map(fn (SaldoCierreCostos $balance): string => $balance->account, $this->closing($con)->balances));
    }

    public function test_a_group_with_no_balance_is_listed_and_added_up_but_gives_no_lines(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 100, 0, '01', '1001'], [self::SALARIES, 0, 100, '01', '1001']]);

        $result = $this->closing($con);

        $this->assertCount(1, $result->balances);
        $this->assertSame([], $result->lines);
        $this->assertSame(['debits' => 100.0, 'credits' => 100.0, 'balance' => 0.0], $result->totals);
    }

    public function test_a_group_takes_the_cost_center_of_one_of_its_lines(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 100, 0, '01', '1001'], [self::SALARIES, 50, 0, '02', '1001']]);

        $result = $this->closing($con);

        $this->assertCount(2, $result->lines);
        $this->assertSame([150.0, 150.0], [$result->lines[0]->debit, $result->lines[1]->credit]);
        $this->assertSame($result->lines[0]->costCenter, $result->lines[1]->costCenter);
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
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 10, 0, '01', str_repeat('9', 35)]]);

        $this->assertSame(str_repeat('9', 30), $this->closing($con)->lines[1]->thirdParty);
    }

    public function test_the_transfer_moves_a_debit_balance_of_the_closing_account_to_the_transfer_account_per_cost_center(): void
    {
        $con = $this->database();
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 1000, 0, '01', self::NIT], [self::CLOSING, 0, 300, '01', self::NIT], [self::CLOSING, 40, 0, '02', self::NIT]]);

        $result = $this->transfer($con);

        $this->assertEqualsCanonicalizing([
            [self::CLOSING, 'Cierre', self::NIT, 1000.0, 300.0, 700.0],
            [self::CLOSING, 'Cierre', self::NIT, 40.0, 0.0, 40.0],
        ], $this->balances($result));
        $this->assertSame([
            [self::TRANSFER, self::NIT, '01', 700.0, 0.0],
            [self::TRANSFER, self::NIT, '02', 40.0, 0.0],
            [self::CLOSING, self::NIT, '01', 0.0, 700.0],
            [self::CLOSING, self::NIT, '02', 0.0, 40.0],
        ], $this->lines($result));
        $this->assertNull($result->totals);
    }

    public function test_the_transfer_moves_a_credit_balance_the_other_way(): void
    {
        $con = $this->database();
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 0, 25, '01', self::NIT]]);

        $this->assertSame([
            [self::TRANSFER, self::NIT, '01', 0.0, 25.0],
            [self::CLOSING, self::NIT, '01', 25.0, 0.0],
        ], $this->lines($this->transfer($con)));
    }

    public function test_the_transfer_puts_the_entity_nit_on_every_line_whatever_the_third_party(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::CLOSING, 5, 0, '01', '1001']]);

        $result = $this->transfer($con);

        $this->assertSame([self::NIT], array_map(fn (SaldoCierreCostos $balance): string => $balance->thirdParty, $result->balances));
        $this->assertSame([self::NIT, self::NIT], array_map(fn (CierreCostosLine $line): string => $line->thirdParty, $result->lines));
    }

    public function test_a_transfer_already_saved_leaves_nothing_to_transfer(): void
    {
        $con = $this->database();
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 500, 0, '01', self::NIT]]);
        $this->voucher($con, 31, 2, '2025-03-31', [[self::TRANSFER, 500, 0, '01', self::NIT], [self::CLOSING, 0, 500, '01', self::NIT]]);

        $result = $this->transfer($con);

        $this->assertSame([0.0], array_map(fn (SaldoCierreCostos $balance): float => $balance->balance, $result->balances));
        $this->assertSame([], $result->lines);
    }

    public function test_a_closing_account_in_several_rows_is_transferred_once_to_the_transfer_account_of_the_first(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO contparametroscierrecostos VALUES ('750299', '750295001', '636009999')");
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 10, 0, '01', self::NIT]]);

        $this->assertSame([
            [self::TRANSFER, self::NIT, '01', 10.0, 0.0],
            [self::CLOSING, self::NIT, '01', 0.0, 10.0],
        ], $this->lines($this->transfer($con)));
    }

    public function test_the_transfer_lines_add_up_per_account_and_cost_center_in_that_order(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO contparametroscierrecostos VALUES ('7503', '750395001', '".self::TRANSFER."')");
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 10, 0, '01', self::NIT], ['750395001', 0, 4, '01', self::NIT]]);

        $this->assertSame([
            [self::TRANSFER, self::NIT, '01', 10.0, 4.0],
            [self::CLOSING, self::NIT, '01', 0.0, 10.0],
            ['750395001', self::NIT, '01', 4.0, 0.0],
        ], $this->lines($this->transfer($con)));
    }

    public function test_the_transfer_balance_is_rounded_to_three_decimals_and_the_shown_amounts_to_two(): void
    {
        $con = $this->database();
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 10.12345, 0, '01', self::NIT]]);

        $result = $this->transfer($con);

        $this->assertSame([10.12, 10.123], [$result->balances[0]->debits, $result->balances[0]->balance]);
        $this->assertSame(10.123, $result->lines[0]->debit);
    }

    public function test_the_parameters_and_the_entity_nit(): void
    {
        $con = $this->database();

        $calculator = new CierreCostosCalculator($this->throwawayConnection(), new LegacyNames($con));

        $this->assertSame([['7502', self::CLOSING, self::TRANSFER]], array_map(fn ($parameter): array => [$parameter->accountToClose, $parameter->closingAccount, $parameter->transferAccount], $calculator->parameters()));
        $this->assertSame(self::NIT, $calculator->entityNit());
        $con->query('DELETE FROM configbasica');
        $this->assertSame('', $calculator->entityNit());
    }

    public function test_each_balance_carries_the_third_party_name(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 1, '2025-03-10', [[self::SALARIES, 10, 0, '01', '1001'], [self::MATERIALS, 5, 0, '01', '9999']]);
        $this->voucher($con, 31, 1, '2025-03-31', [[self::CLOSING, 5, 0, '01', '1001']]);

        $names = fn (CierreCostosResult $result): array => array_map(fn (SaldoCierreCostos $balance): string => $balance->thirdPartyName, $result->balances);

        $this->assertSame(['Ana Gómez', '', 'Ana Gómez'], $names($this->closing($con)));
        $this->assertSame(['Empresa de servicios'], $names($this->transfer($con)));
    }

    public function test_the_result_serializes_its_balances_lines_and_totals(): void
    {
        $result = new CierreCostosResult(
            [new SaldoCierreCostos('7502', 'Costos', '1001', 'Ana Gómez', 5.0, 0.0, 5.0)],
            [new CierreCostosLine('7502', '1001', '01', 0.0, 5.0)],
            ['debits' => 5.0, 'credits' => 0.0, 'balance' => 5.0],
        );

        $this->assertSame([
            'balances' => [['account' => '7502', 'account_name' => 'Costos', 'third_party' => '1001', 'third_party_name' => 'Ana Gómez', 'debits' => 5.0, 'credits' => 0.0, 'balance' => 5.0]],
            'lines' => [['account' => '7502', 'third_party' => '1001', 'cost_center' => '01', 'debit' => 0.0, 'credit' => 5.0]],
            'totals' => ['debits' => 5.0, 'credits' => 0.0, 'balance' => 5.0],
        ], $result->toArray());
    }

    private function closing(mysqli $con): CierreCostosResult
    {
        return (new CierreCostosCalculator($this->throwawayConnection(), new LegacyNames($con)))->closing(new CierreCostosCriteria('2025', 3));
    }

    private function transfer(mysqli $con): CierreCostosResult
    {
        return (new CierreCostosCalculator($this->throwawayConnection(), new LegacyNames($con)))->transfer(new CierreCostosCriteria('2025', 3));
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float}>
     */
    private function balances(CierreCostosResult $result): array
    {
        return array_map(fn (SaldoCierreCostos $balance): array => [
            $balance->account, $balance->accountName, $balance->thirdParty, $balance->debits, $balance->credits, $balance->balance,
        ], $result->balances);
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float}>
     */
    private function lines(CierreCostosResult $result): array
    {
        return array_map(fn (CierreCostosLine $line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->debit, $line->credit], $result->lines);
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
     * One parameter row (7502 into 750295001, transferred to 636002001), the
     * entity's NIT and the names of the accounts and third parties.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE contparametroscierrecostos (cuentacerrar VARCHAR(20) NOT NULL, cuentacierre VARCHAR(20) NOT NULL, cuentatras VARCHAR(20) NOT NULL, PRIMARY KEY (cuentacerrar, cuentacierre, cuentatras))');
        $con->query("INSERT INTO contparametroscierrecostos VALUES ('7502', '".self::CLOSING."', '".self::TRANSFER."')");
        $con->query('CREATE TABLE configbasica (nit VARCHAR(30) NOT NULL PRIMARY KEY)');
        $con->query("INSERT INTO configbasica VALUES ('".self::NIT."')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(30), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'Ana', '', 'Gómez', '', ''), ('".self::NIT."', '', '', '', '', 'Empresa de servicios')");
        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::SALARIES."', 'Sueldos', 'Auxiliar'), ('".self::MATERIALS."', 'Materiales', 'Auxiliar'), ('".self::CLOSING."', 'Cierre', 'Auxiliar')");

        return $con;
    }
}
