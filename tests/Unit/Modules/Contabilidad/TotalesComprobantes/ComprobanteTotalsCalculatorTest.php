<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TotalesComprobantes;

use Modules\Contabilidad\ComprobanteReportCriteria;
use Modules\Contabilidad\TotalesComprobantes\ComprobanteTotalsCalculator;
use Modules\Contabilidad\TotalesComprobantes\ComprobanteTotalsEntry;
use Modules\Contabilidad\TotalesComprobantes\ComprobanteTotalsResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-compincompleto.php and cont-compcompleto.php,
 * quirks included; each quirk has its own test so a later fix is a
 * deliberate change.
 */
final class ComprobanteTotalsCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    private const string MARCH = '2026-03-01';

    private const string MARCH_END = '2026-03-31';

    public function test_the_incomplete_vouchers_are_those_whose_totals_differ_from_their_lines(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [100, 100], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 6, 2, '2026-03-03', [100, 100], [[self::BANK, 120, 0], [self::SUPPLIERS, 0, 120]]);
        $this->voucher($con, 6, 3, '2026-03-04', [100, 100], []);
        $this->voucher($con, 6, 4, '2026-03-05', [100, 90], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);

        $this->assertEqualsCanonicalizing([
            ['6-2', 100.0, 100.0, 120.0, 120.0, true],
            ['6-4', 100.0, 90.0, 100.0, 100.0, true],
        ], $this->incompleteRows($this->calculator($con)->incomplete($this->march())));
    }

    public function test_an_incomplete_voucher_is_flagged_only_when_a_total_is_below_its_lines_and_its_debit_is_not_zero(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [150, 150], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 6, 2, '2026-03-03', [0, 0], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);

        $this->assertEqualsCanonicalizing([
            ['6-1', 150.0, 150.0, 100.0, 100.0, false],
            ['6-2', 0.0, 0.0, 100.0, 100.0, false],
        ], $this->incompleteRows($this->calculator($con)->incomplete($this->march())));
    }

    public function test_the_incomplete_vouchers_add_up_annulled_lines_too(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [100, 100], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 6, 1, '2026-03-02', null, [[self::BANK, 5, 5]], lineStatus: 'N');

        $this->assertSame([['6-1', 100.0, 100.0, 105.0, 105.0, true]], $this->incompleteRows($this->calculator($con)->incomplete($this->march())));
    }

    public function test_annulled_vouchers_and_vouchers_of_other_dates_are_left_out(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-02-28', [100, 100], [[self::BANK, 1, 1]]);
        $this->voucher($con, 6, 2, '2026-03-02', [100, 100], [[self::BANK, 1, 1]], status: '0');

        $this->assertSame([], $this->calculator($con)->incomplete($this->march())->entries);
        $this->assertSame([], $this->calculator($con)->complete($this->march())->entries);
    }

    public function test_the_vouchers_are_sorted_only_by_type_so_within_a_type_they_come_as_the_database_sorts_them(): void
    {
        $con = $this->database();
        $this->voucher($con, 12, 9, '2026-03-20', [1, 1], [[self::BANK, 2, 2]]);
        $this->voucher($con, 6, 8, '2026-03-02', [1, 1], [[self::BANK, 2, 2]]);
        $this->voucher($con, 12, 3, '2026-03-01', [1, 1], [[self::BANK, 2, 2]]);

        foreach ([$this->incompleteRows($this->calculator($con)->incomplete($this->march())), $this->completeRows($this->calculator($con)->complete($this->march()))] as $rows) {
            $numbers = array_column($rows, 0);
            $this->assertSame('6-8', $numbers[0]);
            $this->assertEqualsCanonicalizing(['12-9', '12-3'], array_slice($numbers, 1));
        }
    }

    public function test_the_voucher_type_filter_works_although_the_legacy_screens_failed_with_it(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [1, 1], [[self::BANK, 2, 2]]);
        $this->voucher($con, 12, 1, '2026-03-02', [1, 1], [[self::BANK, 2, 2]]);

        $this->assertSame(['12-1'], array_column($this->incompleteRows($this->calculator($con)->incomplete(new ComprobanteReportCriteria(self::MARCH, self::MARCH_END, '12'))), 0));
        $this->assertSame(['12-1'], array_column($this->completeRows($this->calculator($con)->complete(new ComprobanteReportCriteria(self::MARCH, self::MARCH_END, '12'))), 0));
    }

    public function test_the_incomplete_vouchers_reflect_type_6_on_the_multi_account_page(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [1, 1], [[self::BANK, 2, 2]]);
        $this->voucher($con, 15, 1, '2026-03-02', [1, 1], [[self::BANK, 2, 2]]);
        $this->voucher($con, 99, 1, '2026-03-02', [1, 1], [[self::BANK, 2, 2]]);

        $entries = $this->calculator($con)->incomplete($this->march())->entries;

        $this->assertSame(['cont-egresos-multicuenta-reflejarccpet.php', 'cont-pagotercerosvigant-reflejar.php', ''], array_map(fn (ComprobanteTotalsEntry $entry): string => $entry->reflectPage, $entries));
        $this->assertSame(['Egreso', '6', '3'], [$entries[0]->voucherTypeName, $entries[0]->voucherTypeCode, $entries[0]->voucherCategory]);
        $this->assertSame(['', '', ''], [$entries[2]->voucherTypeName, $entries[2]->voucherTypeCode, $entries[2]->voucherCategory]);
    }

    public function test_the_incomplete_totals_add_the_listed_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [100, 100], [[self::BANK, 120, 0], [self::SUPPLIERS, 0, 110]]);
        $this->voucher($con, 6, 2, '2026-03-03', [50, 40], [[self::BANK, 10, 0], [self::SUPPLIERS, 0, 10]]);
        $this->voucher($con, 6, 3, '2026-03-04', [7, 7], [[self::BANK, 7, 0], [self::SUPPLIERS, 0, 7]]);

        $result = $this->calculator($con)->incomplete($this->march());

        $this->assertSame([150.0, 140.0, 130.0, 120.0], [$result->headerDebit, $result->headerCredit, $result->lineDebit, $result->lineCredit]);
    }

    public function test_the_complete_vouchers_are_those_whose_active_lines_balance_whatever_their_totals(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [999, 0], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 6, 2, '2026-03-03', [100, 100], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 90]]);
        $this->voucher($con, 6, 3, '2026-03-04', [100, 100], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 6, 3, '2026-03-04', null, [[self::BANK, 50, 0]], lineStatus: 'N');

        $this->assertEqualsCanonicalizing([
            ['6-1', 100.0, 100.0],
            ['6-3', 100.0, 100.0],
        ], $this->completeRows($this->calculator($con)->complete($this->march())));
    }

    public function test_a_voucher_with_no_active_lines_counts_as_complete(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [100, 100], []);
        $this->voucher($con, 6, 2, '2026-03-02', [100, 100], [[self::BANK, 100, 0]], lineStatus: 'N');

        $this->assertEqualsCanonicalizing([['6-1', null, null], ['6-2', null, null]], $this->completeRows($this->calculator($con)->complete($this->march())));
    }

    public function test_the_complete_vouchers_leave_out_types_1_2_3_4_5_10_and_11(): void
    {
        $con = $this->database();
        foreach ([1, 2, 3, 4, 5, 10, 11, 12] as $type) {
            $this->voucher($con, $type, 1, '2026-03-02', [1, 1], [[self::BANK, 1, 1]]);
        }

        $this->assertSame(['12-1'], array_column($this->completeRows($this->calculator($con)->complete($this->march())), 0));
        $this->assertSame([], $this->calculator($con)->complete(new ComprobanteReportCriteria(self::MARCH, self::MARCH_END, '5'))->entries);
    }

    public function test_the_complete_totals_add_the_active_lines_of_the_listed_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [0, 0], [[self::BANK, 100, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 6, 2, '2026-03-03', [0, 0], []);
        $this->voucher($con, 12, 1, '2026-03-04', [0, 0], [[self::BANK, 25.5, 25.5]]);

        $result = $this->calculator($con)->complete($this->march());

        $this->assertSame([0.0, 0.0, 125.5, 125.5], [$result->headerDebit, $result->headerCredit, $result->lineDebit, $result->lineCredit]);
    }

    public function test_the_complete_vouchers_take_the_first_type_by_code_and_reflect_type_6_on_the_usual_page(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tipo_comprobante VALUES (9, 'Egreso viejo', 'N', '006', 'S', '8', 0)");
        $this->voucher($con, 6, 1, '2026-03-02', [0, 0], [[self::BANK, 1, 1]]);

        $entry = $this->calculator($con)->complete($this->march())->entries[0];

        $this->assertSame(['Egreso viejo', '6', '8', 'cont-girarcheques-reflejar.php'], [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->reflectPage]);
    }

    public function test_the_filter_lists_the_active_types_by_name_or_by_code(): void
    {
        $calculator = $this->calculator($this->database());

        $this->assertSame(['Egreso', 'Nomina', 'Pago terceros'], array_column($calculator->voucherTypes(), 'name'));
        $this->assertSame(['12', '15', '6'], array_column($calculator->voucherTypes(byCode: true), 'code'));
    }

    private function march(): ComprobanteReportCriteria
    {
        return new ComprobanteReportCriteria(self::MARCH, self::MARCH_END);
    }

    private function calculator(mysqli $con): ComprobanteTotalsCalculator
    {
        return new ComprobanteTotalsCalculator($this->throwawayConnection());
    }

    /**
     * @return list<array{0: string, 1: float, 2: float, 3: float|null, 4: float|null, 5: bool}>
     */
    private function incompleteRows(ComprobanteTotalsResult $result): array
    {
        return array_map(fn (ComprobanteTotalsEntry $entry): array => [
            $entry->voucherTypeCode.'-'.$entry->voucherNumber, $entry->headerDebit, $entry->headerCredit, $entry->lineDebit, $entry->lineCredit, $entry->flagged,
        ], $result->entries);
    }

    /**
     * @return list<array{0: string, 1: float|null, 2: float|null}>
     */
    private function completeRows(ComprobanteTotalsResult $result): array
    {
        return array_map(fn (ComprobanteTotalsEntry $entry): array => [
            ($entry->voucherTypeCode !== '' ? $entry->voucherTypeCode : '?').'-'.$entry->voucherNumber, $entry->lineDebit, $entry->lineCredit,
        ], $result->entries);
    }

    /**
     * A voucher header (unless $totals is null) and its lines.
     *
     * @param  array{0: float|int, 1: float|int}|null  $totals  stored debit and credit totals
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, ?array $totals, array $lines, string $status = '1', string $lineStatus = '1'): void
    {
        if ($totals !== null) {
            $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, 'Concepto', 0, ?, ?, 0, ?)");
            $statement->bind_param('iisdds', $number, $type, $date, $totals[0], $totals[1], $status);
            $statement->execute();
        }
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, ?, '2026', ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $statement->bind_param('ssddsii', $idComp, $line[0], $line[1], $line[2], $lineStatus, $type, $number);
            $statement->execute();
        }
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Egreso', 'S', '6', 'S', '3', 0), (2, 'Nomina', 'S', '12', 'S', '4', 0), (3, 'Pago terceros', 'S', '15', 'S', '5', 0)");

        return $con;
    }
}
