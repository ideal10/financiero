<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarTercero;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\AuxiliarTercero\AuxiliarTerceroCalculator;
use Modules\Contabilidad\AuxiliarTercero\AuxiliarTerceroCriteria;
use Modules\Contabilidad\AuxiliarTercero\AuxiliarTerceroEntry;
use Modules\Contabilidad\AuxiliarTercero\AuxiliarTerceroResult;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-auxiliartercero.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class AuxiliarTerceroCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_each_voucher_line_gets_the_running_balance_and_the_totals(): void
    {
        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'));

        $this->assertSame([
            ['2026-03-10', 'Recibo', '2', '01', self::BANK, 'BANCO UNO', '1001', 'ANA MARIA PEREZ', 'Abono', 2000.0, 250.0, 0.0, 2250.0],
            ['2026-03-11', 'Egreso', '1', '01', self::BANK, 'BANCO UNO', '1001', 'ANA MARIA PEREZ', 'Pago', 2250.0, 0.0, 100.0, 2150.0],
        ], $this->rows($result));
        $this->assertSame(['1001', 'ANA MARIA PEREZ', 2000.0, 250.0, 100.0, 2150.0], [
            $result->thirdParty, $result->thirdPartyName, $result->openingBalance, $result->totalDebits, $result->totalCredits, $result->closingBalance,
        ]);
    }

    public function test_the_opening_balance_counts_the_102_twice_once_it_is_before_the_period(): void
    {
        $fromJanuary1 = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-01-01', '2026-03-31', '2026'));
        $fromJanuary2 = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-01-02', '2026-03-31', '2026'));

        $this->assertSame(1000.0, $fromJanuary1->openingBalance);
        $this->assertSame(['Saldo inicial', 'Recibo', 'Egreso'], array_map(fn (AuxiliarTerceroEntry $entry): string => $entry->voucherTypeName, $fromJanuary1->entries));
        $this->assertSame(2150.0, $fromJanuary1->closingBalance);
        $this->assertSame(2000.0, $fromJanuary2->openingBalance);
    }

    public function test_the_prior_movements_start_on_the_users_fiscal_year_not_the_periods(): void
    {
        $opening = fn (string $fiscalYear): float => $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', $fiscalYear))->openingBalance;

        $this->assertSame(1000.0 + 300 + 1000, $opening('2025'));
        $this->assertSame(1000.0 + 0, $opening('2027'));
    }

    public function test_a_user_with_no_fiscal_year_gets_every_prior_movement(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 20, '2010-05-05', [[self::BANK, 7, 0]]);

        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', ''), $con);

        $this->assertSame(1000.0 + 7 + 300 + 1000, $result->openingBalance);
    }

    public function test_the_102_vouchers_of_any_year_count_in_the_opening_balance(): void
    {
        $con = $this->database();
        $this->voucher($con, 102, 2, '2019-01-01', [[self::BANK, 40, 0]]);
        $this->voucher($con, 102, 3, '2030-01-01', [[self::BANK, 2, 0]]);

        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'), $con);

        $this->assertSame(1042.0 + 1000, $result->openingBalance);
    }

    public function test_the_opening_balance_is_only_the_first_accounts_but_the_lines_take_every_account(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 50, '2026-02-01', [[self::SUPPLIERS, 0, 40]]);
        $this->voucher($con, 102, 4, '2026-01-01', [[self::SUPPLIERS, 0, 5]]);
        $this->voucher($con, 6, 51, '2026-03-20', [[self::SUPPLIERS, 0, 60]]);

        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'), $con);

        // Prior movements: the suppliers' payment (type 6) sorts before the bank's 102, so only its -40 - 5 counts;
        // the 102 vouchers: the bank's (number 1) sorts before the suppliers' (number 4), so only its 1000 counts.
        $this->assertSame(955.0, $result->openingBalance);
        $this->assertSame([self::BANK, self::BANK, self::SUPPLIERS], array_map(fn (AuxiliarTerceroEntry $entry): string => $entry->account, $result->entries));
        $this->assertSame([955.0, 1205.0, 1105.0], array_map(fn (AuxiliarTerceroEntry $entry): float => $entry->balanceBefore, $result->entries));
        $this->assertSame(1045.0, $result->closingBalance);
    }

    public function test_the_period_leaves_out_only_type_7_and_counts_negatives_and_zeros(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 100, 101, 102, 103, 104] as $type) {
            $this->voucher($con, $type, 30, '2026-03-15', [[self::BANK, $type, 0, '01', '3003']]);
        }
        $this->voucher($con, 5, 30, '2026-03-15', [[self::BANK, -5, 0, '01', '3003'], [self::BANK, 0, 0, '01', '3003']]);

        $result = $this->calculate(new AuxiliarTerceroCriteria('3003', '2026-03-01', '2026-03-31', '2026'), $con);

        $this->assertCount(9, $result->entries);
        $this->assertSame(13.0 + 19 + 100 + 101 + 102 + 103 + 104 - 5, $result->totalDebits);
    }

    public function test_the_prior_movements_leave_out_only_type_7(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 100, 101, 103, 104] as $type) {
            $this->voucher($con, $type, 31, '2026-02-15', [[self::BANK, $type, 0, '01', '3003']]);
        }

        $result = $this->calculate(new AuxiliarTerceroCriteria('3003', '2026-03-01', '2026-03-31', '2026'), $con);

        $this->assertSame(13.0 + 19 + 100 + 101 + 103 + 104, $result->openingBalance);
    }

    public function test_the_lines_come_by_date_voucher_type_number_and_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 9, '2026-03-10', [[self::BANK, 1, 0], [self::BANK, 2, 0]]);
        $this->voucher($con, 5, 9, '2026-03-10', [[self::BANK, 3, 0]]);
        $this->voucher($con, 5, 0, '2026-03-10', [[self::BANK, 4, 0]]);

        $debits = array_map(fn (AuxiliarTerceroEntry $entry): float => $entry->debit, $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'), $con)->entries);

        $this->assertSame([4.0, 250.0, 3.0, 1.0, 2.0, 0.0], $debits);
    }

    public function test_each_line_carries_the_voucher_type_code_and_category_the_voucher_screen_opens_it_by(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 4, '2026-03-20', [[self::BANK, 1, 0]]);

        $vouchers = array_map(
            fn (AuxiliarTerceroEntry $entry): array => [$entry->voucherCategory, $entry->voucherType, $entry->voucherNumber],
            $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'), $con)->entries,
        );

        $this->assertSame([['2', '05', '2'], ['3', '6', '1'], ['', '13', '4']], $vouchers);
    }

    public function test_the_third_party_matches_exactly(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 23, '2026-03-05', [[self::BANK, 5, 0, '01', '10011']]);
        $this->voucher($con, 102, 5, '2026-01-01', [[self::BANK, 9, 0, '01', '10011']]);

        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'), $con);

        $this->assertSame(['1001', '1001'], array_map(fn (AuxiliarTerceroEntry $entry): string => $entry->thirdParty, $result->entries));
        $this->assertSame(2000.0, $result->openingBalance);
    }

    public function test_annulled_vouchers_do_not_count(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 40, '2026-02-15', [[self::BANK, 999, 0]], '0');
        $this->voucher($con, 102, 41, '2026-01-01', [[self::BANK, 999, 0]], '0');

        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026'), $con);

        $this->assertSame([2000.0, 250.0], [$result->openingBalance, $result->totalDebits]);
    }

    public function test_the_cost_center_matches_anywhere_in_the_code(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 25, '2026-03-20', [[self::BANK, 6, 0, '12']]);
        $this->voucher($con, 5, 26, '2026-02-20', [[self::BANK, 8, 0, '21']]);
        $this->voucher($con, 102, 6, '2026-01-01', [[self::BANK, 3, 0, '23']]);

        $result = $this->calculate(new AuxiliarTerceroCriteria('1001', '2026-03-01', '2026-03-31', '2026', '2'), $con);

        $this->assertSame([6.0], array_map(fn (AuxiliarTerceroEntry $entry): float => $entry->debit, $result->entries));
        $this->assertSame(8.0 + 3 + 3, $result->openingBalance);
    }

    public function test_a_third_party_with_no_movements_gives_an_empty_report(): void
    {
        $result = $this->calculate(new AuxiliarTerceroCriteria('9999', '2026-03-01', '2026-03-31', '2026'));

        $this->assertSame([0.0, [], 0.0, ''], [$result->openingBalance, $result->entries, $result->closingBalance, $result->thirdPartyName]);
    }

    public function test_the_exported_amounts_keep_14_significant_digits(): void
    {
        $result = new AuxiliarTerceroResult('1', '', 45703413.38499999, [], 0.0, 0.0, 45703413.38499999);

        $this->assertSame(45703413.385, $result->exportedTotals()['opening_balance']);
        $this->assertSame(45703413.385, AuxiliarTerceroResult::exported(45703413.38499999));
    }

    public function test_the_criteria_need_y_m_d_dates(): void
    {
        $criteria = new AuxiliarTerceroCriteria('1', '2026-03-01', '2026-03-31', '2025');
        $this->assertSame(['2026-02-28', '2025-01-01'], [$criteria->dayBefore(), $criteria->fiscalYearStart()]);

        $this->expectException(InvalidArgumentException::class);
        new AuxiliarTerceroCriteria('1', '01/03/2026', '2026-03-31', '2026');
    }

    private function calculate(AuxiliarTerceroCriteria $criteria, ?mysqli $con = null): AuxiliarTerceroResult
    {
        $con ??= $this->database();

        return (new AuxiliarTerceroCalculator($this->throwawayConnection(), new LegacyNames($con)))->calculate($criteria);
    }

    /**
     * @return list<list<float|string>>
     */
    private function rows(AuxiliarTerceroResult $result): array
    {
        return array_map(fn (AuxiliarTerceroEntry $entry): array => [
            $entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->costCenter, $entry->account, $entry->accountName,
            $entry->thirdParty, $entry->thirdPartyName, $entry->detail, $entry->balanceBefore, $entry->debit, $entry->credit, $entry->balanceAfter,
        ], $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string, 4?: string, 5?: string}>  $lines  account, debit, credit, cost center, third party, detail
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, ?, '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[3] ?? '01';
            $thirdParty = $line[4] ?? '1001';
            $detail = $line[5] ?? '';
            $year = substr($date, 0, 4);
            $statement->bind_param('sssssddsii', $idComp, $line[0], $thirdParty, $costCenter, $detail, $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * For third party 1001 on the bank: a December 2025 receipt, the 2026
     * opening vouchers (102 and 7), a March receipt and a March payment;
     * for 2002, a March payment; and an annulled receipt.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::BANK."', 'BANCO UNO', 'Auxiliar'), ('".self::SUPPLIERS."', 'PROVEEDORES', 'Auxiliar')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', 'MARIA', 'PEREZ', '', ''), ('2002', '', '', '', '', 'EMPRESA SAS')");
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(50), codigo VARCHAR(4), id_cat VARCHAR(4))');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', '05', '2'), (2, 'Egreso', '6', '3'), (3, 'Saldo inicial', '102', '1'), (4, 'Apertura', '7', '1')");

        $this->voucher($con, 5, 1, '2025-12-10', [[self::BANK, 300, 0]]);
        $this->voucher($con, 102, 1, '2026-01-01', [[self::BANK, 1000, 0]]);
        $this->voucher($con, 7, 1, '2026-01-01', [[self::BANK, 50, 0]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0, '01', '1001', 'Abono']]);
        $this->voucher($con, 6, 1, '2026-03-11', [[self::BANK, 0, 100, '01', '1001', 'Pago']]);
        $this->voucher($con, 6, 2, '2026-03-12', [[self::BANK, 0, 80, '02', '2002']]);
        $this->voucher($con, 5, 3, '2026-03-13', [[self::BANK, 999, 0]], '0');

        return $con;
    }
}
