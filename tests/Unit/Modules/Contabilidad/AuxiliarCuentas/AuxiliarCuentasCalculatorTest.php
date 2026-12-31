<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaEntry;
use Modules\Contabilidad\AuxiliarCuentas\CuentaAuxiliarCuentas;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasCalculator;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasCriteria;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasResult;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-auxiliarcuentas.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change. The cash
 * account only has receipts (type 5) and the bank only payments (type 6), so
 * the legacy account order always puts the cash first.
 */
final class AuxiliarCuentasCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string CASH = '110505001';

    private const string BANK = '111005001';

    public function test_it_runs_each_accounts_balance_from_its_opening_balance(): void
    {
        $result = $this->calculate($this->criteria());

        $this->assertSame([self::CASH, self::BANK], $this->accounts($result));
        $this->assertSame([
            [self::CASH, '2026-03-10', 'Recibo', '2', '01', 'ANA MARIA PEREZ', 'Recibo', 1300.0, 250.0, 0.0, 1550.0],
            [self::BANK, '2026-03-12', 'Egreso', '2', '02', 'EMPRESA SAS', 'Pago', -50.0, 0.0, 100.0, -150.0],
        ], $this->rows($result));
        $this->assertSame([250.0, 100.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_the_heading_name_comes_from_the_old_chart_only_and_the_lines_name_from_either(): void
    {
        $result = $this->calculate($this->criteria());

        $this->assertSame(['CAJA PLAN ANTERIOR', ''], array_map(fn (CuentaAuxiliarCuentas $a): string => $a->name, $result->accounts));
        $this->assertSame(['CAJA GENERAL', 'BANCO UNO'], array_map(fn (AuxiliarCuentaEntry $e): string => $e->accountName, $result->entries()));
    }

    public function test_unless_consolidated_only_the_first_account_adds_its_opening_vouchers(): void
    {
        $con = $this->database();

        $this->assertSame([1300.0, -50.0], $this->openingBalances($this->calculate($this->criteria(), $con)));
        $this->assertSame([1300.0, 450.0], $this->openingBalances($this->calculate($this->criteria(consolidated: true), $con)));
        $this->assertSame([450.0], $this->openingBalances($this->calculate($this->criteria(self::BANK, self::BANK), $con)));
    }

    public function test_the_first_account_is_the_first_one_found_even_with_no_entries_in_the_period(): void
    {
        $con = $this->database();
        $this->voucher($con, 1, 1, '2026-01-05', [['110505000', 'Sin movimiento en marzo', 1, 0]]);

        $result = $this->calculate($this->criteria('110505000'), $con);

        $this->assertSame([self::CASH, self::BANK], $this->accounts($result));
        $this->assertSame([300.0, -50.0], $this->openingBalances($result));
    }

    public function test_unless_consolidated_only_the_accounts_after_the_first_leave_type_19_and_other_entities_out_of_the_opening_balance(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 5, '2026-02-01', [[self::CASH, 'Concejo', 60, 0, '05']]);
        $this->voucher($con, 6, 5, '2026-02-01', [[self::BANK, 'Concejo', 0, 60, '05']]);
        $this->voucher($con, 19, 1, '2026-02-01', [[self::BANK, 'Consolidacion', 0, 40]]);

        $this->assertSame([1360.0, -50.0], $this->openingBalances($this->calculate($this->criteria(), $con)));
        $this->assertSame([1360.0, 350.0], $this->openingBalances($this->calculate($this->criteria(consolidated: true), $con)));

        $this->voucher($con, 19, 2, '2026-02-01', [[self::CASH, 'Consolidacion', 40, 0]]);
        $this->assertSame([1400.0], $this->openingBalances($this->calculate($this->criteria(self::CASH, self::CASH), $con)));
    }

    public function test_the_opening_vouchers_ignore_the_cost_center_and_the_earlier_movements_do_not(): void
    {
        $result = $this->calculate($this->criteria(costCenter: '2'));

        $this->assertSame([self::BANK], $this->accounts($result));
        $this->assertSame([500.0], $this->openingBalances($result));
    }

    public function test_the_opening_balance_takes_every_earlier_movement_with_types_7_13_and_negative_amounts(): void
    {
        $con = $this->database();
        $this->voucher($con, 7, 1, '2019-01-01', [[self::CASH, 'Apertura', 20, 0]]);
        $this->voucher($con, 13, 1, '2025-12-31', [[self::CASH, 'Cierre', 0, 3]]);
        $this->voucher($con, 100, 1, '2025-12-31', [[self::CASH, 'Tipo 100', 500, 0]]);
        $this->voucher($con, 104, 1, '2025-12-31', [[self::CASH, 'Tipo 104', 500, 0]]);
        $this->voucher($con, 5, 7, '2025-12-31', [[self::CASH, 'Negativo', -50, 0]]);

        $this->assertSame([1300.0 + 20 - 3 - 50], $this->openingBalances($this->calculate($this->criteria(self::CASH, self::CASH), $con)));
    }

    public function test_only_accounts_of_9_or_10_digits_between_the_codes_compared_as_text_count(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 8, '2026-03-15', [['11050501', 'Ocho digitos', 1, 0], ['1105050010', 'Diez digitos', 2, 0], ['11050500100', 'Once digitos', 3, 0]]);

        $this->assertSame([self::CASH, '1105050010'], $this->accounts($this->calculate($this->criteria('1105', '1106'), $con)));
        $this->assertSame([], $this->accounts($this->calculate($this->criteria('1', '1105'), $con)));
        $this->assertSame([self::CASH, '1105050010'], $this->accounts($this->calculate($this->criteria('', '1106'), $con)));
    }

    public function test_the_period_leaves_out_types_7_and_101_to_103_but_counts_13_100_104_and_negative_amounts(): void
    {
        $con = $this->database();
        foreach ([7, 13, 100, 101, 102, 103, 104] as $type) {
            $this->voucher($con, $type, 9, '2026-03-15', [[self::CASH, "Tipo {$type}", $type, 0]]);
        }
        $this->voucher($con, 5, 9, '2026-03-15', [[self::CASH, 'Negativo', -5, 0]]);

        $this->assertSame([5, 13, 100, 104], array_map(fn (AuxiliarCuentaEntry $e): int => $e->voucherType, $this->calculate($this->criteria(self::CASH, self::CASH, '2026-03-15', '2026-03-15'), $con)->entries()));
    }

    public function test_unless_consolidated_the_period_leaves_out_type_19_and_other_entities(): void
    {
        $con = $this->database();
        $this->voucher($con, 19, 3, '2026-03-20', [[self::CASH, 'Consolidacion', 4, 0]]);
        $this->voucher($con, 5, 11, '2026-03-20', [[self::CASH, 'Concejo', 6, 0, '05']]);

        $this->assertSame([250.0, 100.0], $this->totals($this->calculate($this->criteria(), $con)));
        $this->assertSame([260.0, 100.0], $this->totals($this->calculate($this->criteria(consolidated: true), $con)));
    }

    public function test_summarized_adds_up_each_voucher_and_detail_shows_each_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 6, '2026-03-20', [[self::CASH, 'Primera', 10, 0], [self::CASH, 'Segunda', 5, 2]]);
        $amounts = fn (bool $summarized): array => array_map(
            fn (AuxiliarCuentaEntry $e): array => [$e->debit, $e->credit],
            $this->calculate($this->criteria(self::CASH, self::CASH, '2026-03-20', '2026-03-20', summarized: $summarized), $con)->entries(),
        );

        $this->assertSame([[15.0, 2.0]], $amounts(true));
        $this->assertSame([[10.0, 0.0], [5.0, 2.0]], $amounts(false));
    }

    public function test_summarized_shows_the_third_party_and_detail_of_the_vouchers_first_line_of_each_account(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 6, '2026-03-20', [[self::BANK, 'Banco', 1, 0, '01', '2002'], [self::CASH, 'Primera', 10, 0, '02', '2002'], [self::CASH, 'Segunda', 5, 0, '01', '1001']]);

        $entries = $this->calculate($this->criteria('1', '2', '2026-03-20', '2026-03-20', summarized: true), $con)->entries();

        $this->assertEqualsCanonicalizing(
            [[self::CASH, '02', '2002', 'Primera', 15.0], [self::BANK, '01', '2002', 'Banco', 1.0]],
            array_map(fn (AuxiliarCuentaEntry $e): array => [$e->account, $e->costCenter, $e->thirdParty, $e->detail, $e->debit], $entries),
        );
    }

    public function test_the_number_of_queries_does_not_grow_with_the_accounts(): void
    {
        $con = $this->database();
        $db = $this->throwawayConnection();
        $db->enableQueryLog();
        $queries = function (string $accountTo) use ($con, $db): int {
            $db->flushQueryLog();
            (new AuxiliarCuentasCalculator($db, new LegacyNames($con)))->calculate($this->criteria('1105', $accountTo));

            return count($db->getQueryLog());
        };

        $few = $queries(self::CASH);
        $this->voucher($con, 5, 30, '2026-03-20', [['110505002', '', 1, 0], ['110505003', '', 1, 0], ['110505004', '', 1, 0]]);

        $this->assertSame($few, $queries('110505004'));
    }

    public function test_without_reversals_leaves_out_documents_reversed_in_the_period(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 2005, '2026-03-25', [[self::CASH, 'Reversado', 80, 0]]);
        $this->voucher($con, 2005, 2005, '2026-03-26', [[self::CASH, 'Reversion', 0, 80]]);

        $this->assertSame(['2', '2005', '2005'], $this->numbers($this->calculate($this->criteria(self::CASH, self::CASH), $con)));
        $this->assertSame(['2'], $this->numbers($this->calculate($this->criteria(self::CASH, self::CASH, withoutReversals: true), $con)));
    }

    public function test_lines_without_reference_show_only_when_some_document_is_left_out_as_reversed(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 12, '2026-03-27', [[self::CASH, 'Sin referencia', 9, 0]]);
        $con->query("UPDATE comprobante_det SET id_comp = '' WHERE detalle = 'Sin referencia'");

        $this->assertSame(['2'], $this->numbers($this->calculate($this->criteria(self::CASH, self::CASH), $con)));

        $this->voucher($con, 2005, 2005, '2026-03-26', [[self::CASH, 'Reversion', 0, 80]]);
        $this->assertSame(['2', '12'], $this->numbers($this->calculate($this->criteria(self::CASH, self::CASH, withoutReversals: true), $con)));
    }

    public function test_entries_of_the_same_day_follow_the_voucher_type_and_number_then_the_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 14, '2026-03-10', [[self::CASH, 'Segunda', 1, 0], [self::CASH, 'Tercera', 2, 0]]);
        $this->voucher($con, 5, 13, '2026-03-10', [[self::CASH, 'Primera', 1, 0]]);

        $this->assertSame(['Recibo', 'Primera', 'Segunda', 'Tercera'], array_map(
            fn (AuxiliarCuentaEntry $e): string => $e->detail,
            $this->calculate($this->criteria(self::CASH, self::CASH, '2026-03-10', '2026-03-10'), $con)->entries(),
        ));
    }

    public function test_each_entry_carries_the_voucher_type_code_and_category_the_voucher_screen_opens_it_by(): void
    {
        $this->assertSame([['2', '05'], ['3', '6']], array_map(
            fn (AuxiliarCuentaEntry $e): array => [$e->voucherCategory, $e->voucherTypeCode],
            $this->calculate($this->criteria())->entries(),
        ));
    }

    public function test_every_entry_goes_as_one_ledger_to_the_legacy_excel_layout(): void
    {
        $ledger = $this->calculate($this->criteria())->asLedger();

        $this->assertCount(2, $ledger->entries);
        $this->assertSame([250.0, 100.0], [$ledger->totalDebits, $ledger->totalCredits]);
    }

    public function test_the_account_name_is_the_legacy_one(): void
    {
        $con = $this->database();

        $this->assertSame('CAJA GENERAL', (new AuxiliarCuentasCalculator($this->throwawayConnection(), new LegacyNames($con)))->accountName(self::CASH));
        $this->assertSame('', (new AuxiliarCuentasCalculator($this->throwawayConnection(), new LegacyNames($con)))->accountName('999'));
    }

    public function test_the_criteria_need_account_codes_and_y_m_d_dates(): void
    {
        $this->assertSame('2026-02-28', $this->criteria()->dayBefore());

        $this->expectException(InvalidArgumentException::class);
        new AuxiliarCuentasCriteria('1', '2', '01/03/2026', '2026-03-31');
    }

    public function test_the_account_codes_must_be_digits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new AuxiliarCuentasCriteria("1' OR '1", '2', '2026-03-01', '2026-03-31');
    }

    private function criteria(
        string $accountFrom = '1',
        string $accountTo = '2',
        string $dateFrom = '2026-03-01',
        string $dateTo = '2026-03-31',
        string $costCenter = '',
        bool $consolidated = false,
        bool $summarized = false,
        bool $withoutReversals = false,
    ): AuxiliarCuentasCriteria {
        return new AuxiliarCuentasCriteria($accountFrom, $accountTo, $dateFrom, $dateTo, $costCenter, $consolidated, $summarized, $withoutReversals);
    }

    private function calculate(AuxiliarCuentasCriteria $criteria, ?mysqli $con = null): AuxiliarCuentasResult
    {
        $con ??= $this->database();

        return (new AuxiliarCuentasCalculator($this->throwawayConnection(), new LegacyNames($con)))->calculate($criteria);
    }

    /**
     * @return list<string>
     */
    private function accounts(AuxiliarCuentasResult $result): array
    {
        return array_map(fn (CuentaAuxiliarCuentas $a): string => $a->account, $result->accounts);
    }

    /**
     * @return list<float>
     */
    private function openingBalances(AuxiliarCuentasResult $result): array
    {
        return array_map(fn (CuentaAuxiliarCuentas $a): float => $a->entries[0]->balanceBefore, $result->accounts);
    }

    /**
     * @return list<float>
     */
    private function totals(AuxiliarCuentasResult $result): array
    {
        return [$result->totalDebits, $result->totalCredits];
    }

    /**
     * @return list<string>
     */
    private function numbers(AuxiliarCuentasResult $result): array
    {
        return array_map(fn (AuxiliarCuentaEntry $e): string => $e->voucherNumber, $result->entries());
    }

    /**
     * @return list<list<float|string>>
     */
    private function rows(AuxiliarCuentasResult $result): array
    {
        return array_map(fn (AuxiliarCuentaEntry $e): array => [
            $e->account, $e->date, $e->voucherTypeName, $e->voucherNumber, $e->costCenter, $e->thirdPartyName, $e->detail,
            $e->balanceBefore, $e->debit, $e->credit, $e->balanceAfter,
        ], $result->entries());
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
     * Opening vouchers (2018) for both accounts, a February receipt and
     * payment, a March receipt and a March payment for another cost center
     * and third party, and an annulled receipt.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentas VALUES ('".self::CASH."', 'CAJA PLAN ANTERIOR', 'Mayor')");
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::CASH."', 'CAJA GENERAL', 'Auxiliar'), ('".self::BANK."', 'BANCO UNO', 'Auxiliar')");
        $con->query('CREATE TABLE tipo_comprobante (nombre VARCHAR(50), codigo VARCHAR(4), id_cat VARCHAR(4))');
        $con->query("INSERT INTO tipo_comprobante VALUES ('Recibo', '05', '2'), ('Egreso', '6', '3'), ('Cierre', '13', '1')");
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2), nombre VARCHAR(50), estado VARCHAR(1), entidad VARCHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'Central', 'S', 'S'), ('02', 'Salud', 'S', 'S'), ('05', 'Concejo', 'S', 'N')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', 'MARIA', 'PEREZ', '', ''), ('2002', '', '', '', '', 'EMPRESA SAS')");

        $this->voucher($con, 102, 1, '2018-01-01', [[self::CASH, 'Saldo inicial', 1000, 0], [self::BANK, 'Saldo inicial', 500, 0]]);
        $this->voucher($con, 5, 1, '2026-02-10', [[self::CASH, 'Recibo', 300, 0]]);
        $this->voucher($con, 6, 1, '2026-02-11', [[self::BANK, 'Pago', 0, 50]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::CASH, 'Recibo', 250, 0]]);
        $this->voucher($con, 6, 2, '2026-03-12', [[self::BANK, 'Pago', 0, 100, '02', '2002']]);
        $this->voucher($con, 5, 4, '2026-03-12', [[self::CASH, 'Anulado', 999, 0]], '0');

        return $con;
    }
}
