<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCalculator;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionEntry;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionWorksheet;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-conciliacionNuevo.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class ConciliacionCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_the_balances_and_totals_of_october(): void
    {
        $worksheet = $this->calculate('2026-10-01', '2026-10-31');

        $this->assertSame(
            [1234.57, 734.57, 680.0, 960.0, 400.0, 0.0, 610.0, 150.0, 1010.0, 150.0, 500.0],
            [
                $worksheet->statementBalance, round($worksheet->difference, 2), $worksheet->openingBalance, $worksheet->closingBalance,
                $worksheet->reconciledDebit, $worksheet->reconciledCredit, $worksheet->pendingDebit, $worksheet->pendingCredit,
                $worksheet->totalDebit, $worksheet->totalCredit, $worksheet->calculatedStatementBalance,
            ],
        );
    }

    public function test_the_vouchers_one_row_each_by_date_with_their_lines_added_up(): void
    {
        $this->assertSame(
            [
                ['5 1', '2025-12-15', 600.0, 0.0, false, true, ''],
                ['5 5', '2026-09-29', 10.0, 0.0, false, true, ''],
                ['5 2', '2026-10-05', 400.0, 0.0, true, true, '2026-10-31'],
                ['6 3', '2026-10-10', 0.0, 150.0, false, true, ''],
            ],
            $this->rows($this->calculate('2026-10-01', '2026-10-31')),
        );
    }

    public function test_a_voucher_carries_its_type_name_third_party_and_reconciliation_period(): void
    {
        $entry = $this->calculate('2026-10-01', '2026-10-31')->entries[2];

        $this->assertSame(['INGRESOS', 'ACME SAS', '2026-10-01', '31/10/2026', true], [$entry->voucherTypeName, $entry->thirdPartyName, $entry->reconciledFrom, $entry->reconciliationDate, $entry->inReconciledTab]);
        $this->assertSame(['5', '3'], [$entry->voucherTypeCode, $entry->voucherCategory]);
    }

    /** The opening balance of November takes the 102 of October (70) and these two in full. */
    public function test_the_opening_balance_counts_types_7_and_102_but_the_period_movement_does_not(): void
    {
        $con = $this->database();
        $this->voucher($con, 7, 2, '2026-10-15', [[self::BANK, 1000, 0]]);
        $this->voucher($con, 102, 2, '2026-10-15', [[self::BANK, 1000, 0]]);

        $this->assertSame(960.0, $this->calculate('2026-10-01', '2026-10-31', $con)->closingBalance);
        $this->assertSame(3030.0, $this->calculate('2026-11-01', '2026-11-30', $con)->openingBalance);
    }

    public function test_type_104_is_listed_only_for_periods_starting_by_2018_and_103_never(): void
    {
        $con = $this->database();
        $this->voucher($con, 104, 2, '2017-12-01', [[self::BANK, 5, 0]]);
        $this->voucher($con, 103, 2, '2017-12-01', [[self::BANK, 7, 0]]);

        $keys = fn (string $from, string $to): array => array_column($this->rows($this->calculate($from, $to, $con)), 0);

        $this->assertSame(['104 2'], $keys('2018-01-01', '2018-01-31'));
        $this->assertSame([], $keys('2018-01-02', '2018-01-31'));
    }

    public function test_a_voucher_reconciled_up_to_the_start_date_is_left_out(): void
    {
        $this->assertNotContains('5 4', array_column($this->rows($this->calculate('2026-10-01', '2026-10-31')), 0));
    }

    public function test_a_voucher_reconciled_in_a_later_period_shows_its_end_without_a_switch(): void
    {
        $con = $this->database();
        $this->reconcile($con, '5 5', '2026-10-01', '2026-10-31');

        $entry = $this->calculate('2026-09-01', '2026-09-30', $con)->entries[2];

        $this->assertSame(['5 5', false, false, '2026-10-31', '31/10/2026'], [$entry->voucherKey, $entry->isChecked, $entry->canToggle, $entry->reconciledThrough, $entry->reconciliationDate]);
    }

    public function test_the_statement_balance_is_of_exactly_the_period(): void
    {
        $this->assertSame(0.0, $this->calculate('2026-10-02', '2026-10-31')->statementBalance);
    }

    public function test_a_difference_from_0_to_1_is_none_but_a_negative_one_stays(): void
    {
        $con = $this->database();
        $con->query('UPDATE conciliacion_cab SET extractobanc = 500.75');
        $this->assertSame(0.0, $this->calculate('2026-10-01', '2026-10-31', $con)->difference);

        $con->query('UPDATE conciliacion_cab SET extractobanc = 499.5');
        $this->assertSame(-0.5, $this->calculate('2026-10-01', '2026-10-31', $con)->difference);
    }

    public function test_an_account_without_vouchers_is_all_zero(): void
    {
        $worksheet = (new ConciliacionCalculator($this->database()))->calculate(new ConciliacionCriteria('111005999', '2026-10-01', '2026-10-31'));

        $this->assertSame([0.0, 0.0, 0.0, []], [$worksheet->openingBalance, $worksheet->closingBalance, $worksheet->difference, $worksheet->entries]);
    }

    public function test_the_summary_has_the_same_balances_and_totals_without_the_vouchers(): void
    {
        $con = $this->database();
        $criteria = new ConciliacionCriteria(self::BANK, '2026-10-01', '2026-10-31');

        $worksheet = (new ConciliacionCalculator($con))->calculate($criteria)->toArray();
        $summary = (new ConciliacionCalculator($con))->summarize($criteria)->toArray();

        $this->assertNotSame([], $worksheet['entries']);
        $this->assertSame([], $summary['entries']);
        unset($worksheet['entries'], $summary['entries']);
        $this->assertSame($worksheet, $summary);
    }

    public function test_the_summary_repeats_the_lines_of_a_repeated_voucher_type_as_the_screen_does(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tipo_comprobante (nombre, codigo, id_cat) VALUES ('EGRESOS BIS', '6', 4)");
        $criteria = new ConciliacionCriteria(self::BANK, '2026-10-01', '2026-10-31');

        $worksheet = (new ConciliacionCalculator($con))->calculate($criteria);
        $summary = (new ConciliacionCalculator($con))->summarize($criteria);

        /* The 150 payment counts twice on the screen, so it does in the summary. */
        $this->assertSame(300.0, $worksheet->pendingCredit);
        $this->assertSame([$worksheet->pendingCredit, $worksheet->calculatedStatementBalance, $worksheet->difference], [$summary->pendingCredit, $summary->calculatedStatementBalance, $summary->difference]);
    }

    private function calculate(string $from, string $to, ?mysqli $con = null): ConciliacionWorksheet
    {
        return (new ConciliacionCalculator($con ?? $this->database()))->calculate(new ConciliacionCriteria(self::BANK, $from, $to));
    }

    /**
     * @return list<array{0: string, 1: string, 2: float, 3: float, 4: bool, 5: bool, 6: string}>
     */
    private function rows(ConciliacionWorksheet $worksheet): array
    {
        return array_map(fn (ConciliacionEntry $entry): array => [
            $entry->voucherKey, $entry->date, $entry->debit, $entry->credit, $entry->isChecked, $entry->canToggle, $entry->reconciledThrough,
        ], $worksheet->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, 'CONCEPTO', 0, 0, 0, 0, ?)");
        $statement->bind_param('iiss', $number, $type, $date, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '900', '01', '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('ssddsii', $idComp, $line[0], $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    private function reconcile(mysqli $con, string $voucher, string $from, string $to): void
    {
        $statement = $con->prepare("INSERT INTO conciliacion (id_comp, cuenta, id_det, valordeb, valorcred, fecha, vigencia, periodo1, periodo2) VALUES (?, ?, 0, 0, 0, ?, '2026', ?, ?)");
        $account = self::BANK;
        $statement->bind_param('sssss', $voucher, $account, $to, $from, $to);
        $statement->execute();
    }

    /**
     * The bank account with 680 by September 2026 (a type 7 voucher
     * included), 400 in and 150 out in October plus types 102 and 104, and
     * the October reconciliation saved with one voucher.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE conciliacion (id_comp VARCHAR(20) NOT NULL, cuenta VARCHAR(10) NOT NULL, id_det DOUBLE NOT NULL, valordeb DOUBLE NOT NULL, valorcred DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, PRIMARY KEY (id_comp, cuenta, id_det))');
        $con->query('CREATE TABLE conciliacion_cab (cuenta VARCHAR(10) NOT NULL, extractobanc DOUBLE NOT NULL, extractocalc DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, id_conc DOUBLE NOT NULL AUTO_INCREMENT, PRIMARY KEY (id_conc))');
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, codigo VARCHAR(4) NOT NULL, id_cat INT NULL)');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO tipo_comprobante (nombre, codigo, id_cat) VALUES ('INGRESOS', '5', 3), ('EGRESOS', '6', 4)");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('900', '', '', '', '', 'ACME SAS')");

        $this->voucher($con, 5, 1, '2025-12-15', [[self::BANK, 600, 0], ['240101001', 0, 600]]);
        $this->voucher($con, 7, 1, '2026-09-20', [[self::BANK, 50, 0]]);
        $this->voucher($con, 5, 4, '2026-09-28', [[self::BANK, 20, 0]]);
        $this->voucher($con, 5, 5, '2026-09-29', [[self::BANK, 10, 0]]);
        $this->voucher($con, 5, 2, '2026-10-05', [[self::BANK, 300, 0], [self::BANK, 100, 0]]);
        $this->voucher($con, 6, 3, '2026-10-10', [[self::BANK, 0, 150]]);
        $this->voucher($con, 102, 1, '2026-10-12', [[self::BANK, 70, 0]]);
        $this->voucher($con, 104, 1, '2026-10-13', [[self::BANK, 30, 0]]);
        $this->voucher($con, 5, 9, '2026-10-14', [[self::BANK, 5000, 0]], status: '0');

        $this->reconcile($con, '5 2', '2026-10-01', '2026-10-31');
        $this->reconcile($con, '5 4', '2026-09-01', '2026-09-30');
        $con->query("INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES ('".self::BANK."', 1234.567, 0, 0, '2026-11-01', '2026', '2026-10-01', '2026-10-31')");

        return $con;
    }
}
