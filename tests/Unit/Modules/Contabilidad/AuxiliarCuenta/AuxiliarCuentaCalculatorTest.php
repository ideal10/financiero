<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuenta;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCalculator;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCriteria;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaEntry;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaResult;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-auxiliarcuenta.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class AuxiliarCuentaCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_it_runs_the_balance_from_the_opening_balance_through_each_voucher(): void
    {
        $result = $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'));

        $this->assertSame(1300.0, $result->openingBalance);
        $this->assertSame([
            ['2026-03-10', 'Recibo', '2', '01', 'ANA MARIA PEREZ', 'Recibo', 1300.0, 250.0, 0.0, 1550.0],
            ['2026-03-11', 'Recibo', '3', '02', 'EMPRESA SAS', 'Recibo salud', 1550.0, 150.0, 0.0, 1700.0],
        ], $this->rows($result));
        $this->assertSame([400.0, 0.0, 1700.0], [$result->totalDebits, $result->totalCredits, $result->closingBalance]);
        $this->assertSame('BANCO UNO', $result->accountName);
        $this->assertSame('BANCO UNO', $result->entries[0]->accountName);
    }

    public function test_summarized_adds_up_each_voucher_and_detail_shows_each_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 6, '2026-03-20', [[self::BANK, 'Primera', 10, 0], [self::BANK, 'Segunda', 5, 2]]);
        $criteria = fn (bool $summarized): AuxiliarCuentaCriteria => new AuxiliarCuentaCriteria(self::BANK, '2026-03-20', '2026-03-20', summarized: $summarized);

        $this->assertSame([[15.0, 2.0]], array_map(fn (AuxiliarCuentaEntry $e): array => [$e->debit, $e->credit], $this->calculate($criteria(true), $con)->entries));
        $this->assertSame([[10.0, 0.0], [5.0, 2.0]], array_map(fn (AuxiliarCuentaEntry $e): array => [$e->debit, $e->credit], $this->calculate($criteria(false), $con)->entries));
    }

    public function test_the_opening_balance_takes_every_movement_before_the_period_with_types_7_and_13(): void
    {
        $con = $this->database();
        $this->voucher($con, 1, 1, '2015-06-01', [[self::BANK, 'Antiguo', 7, 0]]);
        $this->voucher($con, 7, 1, '2019-01-01', [[self::BANK, 'Saldo inicial viejo', 20, 0]]);
        $this->voucher($con, 13, 1, '2025-12-31', [[self::BANK, 'Cierre', 0, 3]]);
        $this->voucher($con, 100, 1, '2025-12-31', [[self::BANK, 'Tipo 100', 500, 0]]);
        $this->voucher($con, 104, 1, '2025-12-31', [[self::BANK, 'Tipo 104', 500, 0]]);
        $this->voucher($con, 5, 7, '2025-12-31', [[self::BANK, 'Negativo', -50, 0]]);

        $this->assertSame(1300.0 + 7 + 20 - 3, $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con)->openingBalance);
    }

    public function test_the_opening_vouchers_count_only_for_accounts_of_more_than_8_digits(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 2, '2018-01-01', [['11100501', 'Saldo inicial', 1000, 0]]);
        $this->voucher($con, 5, 8, '2026-02-10', [['11100501', 'Recibo', 300, 0]]);

        $this->assertSame(300.0, $this->calculate(new AuxiliarCuentaCriteria('11100501', '2026-03-01', '2026-03-31'), $con)->openingBalance);
        $this->assertSame(1300.0, $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con)->openingBalance);
    }

    public function test_the_period_leaves_out_types_101_to_103_and_7_after_2017_but_counts_100_104_and_negative_amounts(): void
    {
        $con = $this->database();
        foreach ([7, 100, 101, 102, 103, 104] as $type) {
            $this->voucher($con, $type, 9, '2026-03-15', [[self::BANK, "Tipo {$type}", $type, 0]]);
        }
        $this->voucher($con, 5, 9, '2026-03-15', [[self::BANK, 'Negativo', -5, 0]]);
        $this->voucher($con, 7, 9, '2017-03-15', [[self::BANK, 'Tipo 7', 7, 0]]);

        $this->assertSame([5, 100, 104], $this->types($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-15', '2026-03-15'), $con)));
        $this->assertSame([7], $this->types($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2017-03-15', '2017-03-15'), $con)));
    }

    public function test_closing_vouchers_count_only_when_asked(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 2, '2026-03-31', [[self::BANK, 'Cierre', 0, 1700]]);

        $this->assertSame([5, 5], $this->types($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con)));
        $this->assertSame([5, 5, 13], $this->types($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31', includeClosing: true), $con)));
    }

    public function test_unless_consolidated_type_19_and_other_entities_are_left_out(): void
    {
        $con = $this->database();
        $this->voucher($con, 19, 1, '2026-02-01', [[self::BANK, 'Consolidacion', 40, 0]]);
        $this->voucher($con, 5, 10, '2026-02-01', [[self::BANK, 'Concejo', 60, 0, '05']]);
        $this->voucher($con, 19, 2, '2026-03-20', [[self::BANK, 'Consolidacion', 4, 0]]);
        $this->voucher($con, 5, 11, '2026-03-20', [[self::BANK, 'Concejo', 6, 0, '05']]);

        $separate = $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con);
        $consolidated = $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31', consolidated: true), $con);

        $this->assertSame([1300.0, 400.0], [$separate->openingBalance, $separate->totalDebits]);
        $this->assertSame([1400.0, 410.0], [$consolidated->openingBalance, $consolidated->totalDebits]);
    }

    public function test_without_reversals_leaves_out_documents_reversed_in_the_period(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 2005, '2026-03-25', [[self::BANK, 'Reversado', 80, 0]]);
        $this->voucher($con, 2005, 2005, '2026-03-26', [[self::BANK, 'Reversion', 0, 80]]);

        $this->assertSame(['2', '3'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con)));
        $this->assertSame(['2', '3', '2005', '2005'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31', withoutReversals: false), $con)));
    }

    public function test_lines_without_reference_show_only_when_some_document_is_left_out_as_reversed(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 12, '2026-03-27', [[self::BANK, 'Sin referencia', 9, 0]]);
        $con->query("UPDATE comprobante_det SET id_comp = '' WHERE detalle = 'Sin referencia'");

        $this->assertSame(['2', '3'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con)));

        $this->voucher($con, 2005, 2005, '2026-03-26', [[self::BANK, 'Reversion', 0, 80]]);
        $this->assertSame(['2', '3', '12'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'), $con)));
        $this->assertSame(['2', '3', '2005'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31', withoutReversals: false), $con)));
    }

    public function test_the_cost_center_matches_anywhere_in_the_code(): void
    {
        $con = $this->database();

        $this->assertSame(['3'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31', costCenter: '2'), $con)));
        $this->assertSame(['2'], $this->numbers($this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31', costCenter: '01'), $con)));
    }

    public function test_the_old_chart_name_comes_first(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentas VALUES ('".self::BANK."', 'NOMBRE PLAN ANTERIOR', 'Auxiliar')");

        $this->assertSame('NOMBRE PLAN ANTERIOR', (new AuxiliarCuentaCalculator($this->throwawayConnection(), new LegacyNames($con)))->accountName(self::BANK));
        $this->assertSame('', (new AuxiliarCuentaCalculator($this->throwawayConnection(), new LegacyNames($con)))->accountName('999'));
    }

    public function test_entries_of_the_same_day_follow_the_voucher_type_and_number(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-10', [[self::BANK, 'Egreso', 0, 1]]);
        $this->voucher($con, 5, 1, '2026-03-10', [[self::BANK, 'Recibo', 1, 0]]);

        $this->assertSame(['5 1', '5 2', '6 1'], array_map(
            fn (AuxiliarCuentaEntry $e): string => "{$e->voucherType} {$e->voucherNumber}",
            $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-10', '2026-03-10'), $con)->entries,
        ));
    }

    public function test_each_entry_carries_the_voucher_type_code_and_category_the_voucher_screen_opens_it_by(): void
    {
        $con = $this->database();
        $this->voucher($con, 8, 1, '2026-03-12', [[self::BANK, 'Sin tipo', 1, 0]]);

        $this->assertSame([['2', '05', '2'], ['2', '05', '3'], ['', '8', '1']], array_map(
            fn (AuxiliarCuentaEntry $e): array => [$e->voucherCategory, $e->voucherTypeCode, $e->voucherNumber],
            $this->calculate(new AuxiliarCuentaCriteria(self::BANK, '2026-03-10', '2026-03-12'), $con)->entries,
        ));
    }

    public function test_the_exported_totals_keep_14_significant_digits(): void
    {
        $result = new AuxiliarCuentaResult(self::BANK, '', 45703413.38499999, [], 0.0, 0.0, 45703413.38499999);

        $this->assertSame(45703413.385, $result->exportedTotals()['opening_balance']);
        $this->assertSame(45703413.38499999, $result->toArray()['opening_balance']);
    }

    public function test_the_criteria_need_an_account_and_y_m_d_dates(): void
    {
        $this->assertSame('2026-02-28', (new AuxiliarCuentaCriteria(self::BANK, '2026-03-01', '2026-03-31'))->dayBefore());

        $this->expectException(InvalidArgumentException::class);
        new AuxiliarCuentaCriteria(self::BANK, '01/03/2026', '2026-03-31');
    }

    private function calculate(AuxiliarCuentaCriteria $criteria, ?mysqli $con = null): AuxiliarCuentaResult
    {
        $con ??= $this->database();

        return (new AuxiliarCuentaCalculator($this->throwawayConnection(), new LegacyNames($con)))->calculate($criteria);
    }

    /**
     * @return list<list<float|string>>
     */
    private function rows(AuxiliarCuentaResult $result): array
    {
        return array_map(fn (AuxiliarCuentaEntry $e): array => [
            $e->date, $e->voucherTypeName, $e->voucherNumber, $e->costCenter, $e->thirdPartyName, $e->detail,
            $e->balanceBefore, $e->debit, $e->credit, $e->balanceAfter,
        ], $result->entries);
    }

    /**
     * @return list<int>
     */
    private function types(AuxiliarCuentaResult $result): array
    {
        return array_map(fn (AuxiliarCuentaEntry $e): int => $e->voucherType, $result->entries);
    }

    /**
     * @return list<string>
     */
    private function numbers(AuxiliarCuentaResult $result): array
    {
        return array_map(fn (AuxiliarCuentaEntry $e): string => $e->voucherNumber, $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float|int, 3: float|int, 4?: string, 5?: string}>  $lines  account, detail, debit, credit, cost center, third party
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, ?, '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[4] ?? '01';
            $thirdParty = $line[5] ?? '1001';
            $year = substr($date, 0, 4);
            $statement->bind_param('sssssddsii', $idComp, $line[0], $thirdParty, $costCenter, $line[1], $line[2], $line[3], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * An opening voucher (2018), a February receipt, a March receipt, a
     * March receipt for another cost center and third party, and an
     * annulled one.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::BANK."', 'BANCO UNO', 'Auxiliar'), ('111005', 'CUENTA CORRIENTE', 'Mayor')");
        $con->query('CREATE TABLE tipo_comprobante (nombre VARCHAR(50), codigo VARCHAR(4), id_cat VARCHAR(4))');
        $con->query("INSERT INTO tipo_comprobante VALUES ('Recibo', '05', '2'), ('Egreso', '6', '3'), ('Cierre', '13', '1')");
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2), nombre VARCHAR(50), estado VARCHAR(1), entidad VARCHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'Central', 'S', 'S'), ('02', 'Salud', 'S', 'S'), ('05', 'Concejo', 'S', 'N')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', 'MARIA', 'PEREZ', '', ''), ('2002', '', '', '', '', 'EMPRESA SAS')");

        $this->voucher($con, 102, 1, '2018-01-01', [[self::BANK, 'Saldo inicial', 1000, 0]]);
        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 'Recibo', 300, 0]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 'Recibo', 250, 0]]);
        $this->voucher($con, 5, 3, '2026-03-11', [[self::BANK, 'Recibo salud', 150, 0, '02', '2002']]);
        $this->voucher($con, 5, 4, '2026-03-12', [[self::BANK, 'Anulado', 999, 0]], '0');

        return $con;
    }
}
