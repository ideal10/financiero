<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComprobantesDescuadradosCentroCosto;

use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCriteria;
use Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\DescuadreCentroCosto;
use Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\ComprobantesDescuadradosCentroCostoCalculator;
use Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\ComprobantesDescuadradosCentroCostoEntry;
use Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\ComprobantesDescuadradosCentroCostoResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-compdescuadradoscc.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class ComprobantesDescuadradosCentroCostoCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_the_unbalanced_cost_centers_of_the_period_with_the_totals(): void
    {
        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-03-01', '2026-03-31'));

        $this->assertSame([
            ['cost_center', 'Recibo', '5', '2', '2', '2026-03-10', 'Abono', '01', 250.0, 200.0, 'contabilidad/herramientas/reflejar/recibo-caja/ver'],
            ['cost_center', 'Egreso', '6', '3', '1', '2026-03-11', 'Pago', '01', 0.0, 100.0, 'cont-girarcheques-reflejar.php'],
        ], $this->rows($result));
        $this->assertSame([250.0, 300.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_balanced_annulled_and_other_dates_do_not_count(): void
    {
        $this->assertSame([], $this->calculate(new ComprobantesDescuadradosCriteria('2026-02-01', '2026-02-28'))->entries);
    }

    public function test_a_balanced_voucher_comes_once_for_each_cost_center_that_does_not_balance(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 20, '2026-04-01', [[self::BANK, 100, 0, '01'], [self::SUPPLIERS, 0, 100, '02'], [self::BANK, 50, 0, '03'], [self::SUPPLIERS, 0, 50, '03']]);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-04-01', '2026-04-01'), $con);

        $rows = array_map(fn (ComprobantesDescuadradosCentroCostoEntry $entry): array => [$entry->costCenter, $entry->debit, $entry->credit], $result->entries);
        usort($rows, fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $this->assertSame([['01', 100.0, 0.0], ['02', 0.0, 100.0]], $rows);
        $this->assertSame([100.0, 100.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_a_balanced_cost_center_that_is_not_two_characters_long_comes_and_adds_to_the_totals(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 21, '2026-04-02', [[self::BANK, 70, 0, ''], [self::SUPPLIERS, 0, 70, '']]);
        $this->voucher($con, 5, 22, '2026-04-02', [[self::BANK, 30, 0, '1'], [self::SUPPLIERS, 0, 30, '1']]);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-04-02', '2026-04-02'), $con);

        $this->assertSame([['21', '', 70.0, 70.0], ['22', '1', 30.0, 30.0]], array_map(
            fn (ComprobantesDescuadradosCentroCostoEntry $entry): array => [$entry->voucherNumber, $entry->costCenter, $entry->debit, $entry->credit],
            $result->entries,
        ));
        $this->assertSame([100.0, 100.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_debits_and_credits_are_compared_rounded_to_cents(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 23, '2026-04-03', [[self::BANK, 100.004, 0, '01'], [self::SUPPLIERS, 0, 100, '01']]);
        $this->voucher($con, 5, 24, '2026-04-03', [[self::BANK, 100.006, 0, '01'], [self::SUPPLIERS, 0, 100, '01']]);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-04-03', '2026-04-03'), $con);

        $this->assertSame(['24'], array_map(fn (ComprobantesDescuadradosCentroCostoEntry $entry): string => $entry->voucherNumber, $result->entries));
    }

    public function test_the_voucher_type_is_matched_as_text_with_like(): void
    {
        $this->assertCount(1, $this->calculate(new ComprobantesDescuadradosCriteria('2026-03-01', '2026-03-31', '5'))->entries);
        $this->assertSame([], $this->calculate(new ComprobantesDescuadradosCriteria('2026-03-01', '2026-03-31', '05'))->entries);
    }

    public function test_a_voucher_stored_twice_adds_its_lines_twice(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (1, 6, '2026-03-11', 'Pago', 0, 0, 0, 0, '1')");

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-03-11', '2026-03-11'), $con);

        $this->assertSame(200.0, $result->entries[0]->credit);
    }

    public function test_a_type_with_no_reflect_page_keeps_the_page_of_the_row_before_it(): void
    {
        $con = $this->database();
        $this->voucher($con, 1, 1, '2026-05-01', [[self::BANK, 10, 0, '01']]);
        $this->voucher($con, 6, 9, '2026-05-01', [[self::BANK, 10, 0, '01']]);
        $this->voucher($con, 7, 1, '2026-05-01', [[self::BANK, 10, 0, '01']]);

        $pages = array_map(fn (ComprobantesDescuadradosCentroCostoEntry $entry): ?string => $entry->reflectPage, $this->calculate(new ComprobantesDescuadradosCriteria('2026-05-01', '2026-05-01'), $con)->entries);

        $this->assertSame(['', 'cont-girarcheques-reflejar.php', 'cont-girarcheques-reflejar.php'], $pages);
    }

    public function test_a_type_with_no_row_has_no_name_and_does_not_open_the_voucher(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 4, '2026-05-02', [[self::BANK, 1, 0, '01']]);

        $entry = $this->calculate(new ComprobantesDescuadradosCriteria('2026-05-02', '2026-05-02'), $con)->entries[0];

        $this->assertSame(['', '', ''], [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory]);
    }

    public function test_the_blank_account_and_no_lines_checks_never_list_a_voucher_as_the_legacy_end_date_cannot_be_read(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 30, '2026-06-01', [[self::BANK, 40, 0, '01'], ['', 0, 40, '01']]);
        $this->voucher($con, 6, 31, '2026-06-01', []);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-06-01', '2026-06-01'), $con);

        $this->assertSame([], $result->entries);
        $this->assertSame([0.0, 0.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_each_kind_of_row_describes_itself_as_the_legacy_screen_did(): void
    {
        $row = fn (DescuadreCentroCosto $issue, string $status = ''): string => (new ComprobantesDescuadradosCentroCostoEntry($issue, '', '', '', '1', '2026-06-01', 'Ajuste', '01', 0.0, 0.0, status: $status))->description();

        $this->assertSame('Ajuste', $row(DescuadreCentroCosto::CostCenter));
        $this->assertSame("Ajuste - CUENTA NO EXISTE ''", $row(DescuadreCentroCosto::BlankAccount));
        $this->assertSame('EL COMPROBANTE NO TIENE MOVIMIENTOS - Estado: ACTIVO', $row(DescuadreCentroCosto::NoLines, '1'));
        $this->assertSame('EL COMPROBANTE NO TIENE MOVIMIENTOS - Estado: PASIVO', $row(DescuadreCentroCosto::NoLines, '0'));
    }

    public function test_the_rows_come_by_voucher_type_and_number(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 2, '2026-05-04', [[self::BANK, 1, 0, '01']]);
        $this->voucher($con, 5, 9, '2026-05-05', [[self::BANK, 1, 0, '01']]);
        $this->voucher($con, 5, 8, '2026-05-06', [[self::BANK, 1, 0, '01']]);

        $numbers = array_map(fn (ComprobantesDescuadradosCentroCostoEntry $entry): string => $entry->voucherTypeCode.'-'.$entry->voucherNumber, $this->calculate(new ComprobantesDescuadradosCriteria('2026-05-04', '2026-05-06'), $con)->entries);

        $this->assertSame(['5-8', '5-9', '6-2'], $numbers);
    }

    public function test_an_empty_period_gives_an_empty_report(): void
    {
        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2030-01-01', '2030-01-31'));

        $this->assertSame([[], 0.0, 0.0], [$result->entries, $result->totalDebits, $result->totalCredits]);
    }

    public function test_the_report_serializes_each_row_with_its_cost_center(): void
    {
        $entry = new ComprobantesDescuadradosCentroCostoEntry(DescuadreCentroCosto::CostCenter, 'Recibo', '5', '2', '7', '2026-06-01', 'Abono', '03', 10.0, 0.0, 'contabilidad/herramientas/reflejar/recibo-caja/ver');

        $this->assertSame(
            ['entries' => [[
                'issue' => 'cost_center', 'voucher_type_name' => 'Recibo', 'voucher_type_code' => '5', 'voucher_category' => '2', 'voucher_number' => '7',
                'date' => '2026-06-01', 'description' => 'Abono', 'cost_center' => '03', 'debit' => 10.0, 'credit' => 0.0, 'reflect_page' => 'contabilidad/herramientas/reflejar/recibo-caja/ver',
            ]], 'total_debits' => 10.0, 'total_credits' => 0.0],
            (new ComprobantesDescuadradosCentroCostoResult([$entry], 10.0, 0.0))->toArray(),
        );
    }

    private function calculate(ComprobantesDescuadradosCriteria $criteria, ?mysqli $con = null): ComprobantesDescuadradosCentroCostoResult
    {
        $con ??= $this->database();

        return (new ComprobantesDescuadradosCentroCostoCalculator($this->throwawayConnection()))->calculate($criteria);
    }

    /**
     * @return list<list<float|string|null>>
     */
    private function rows(ComprobantesDescuadradosCentroCostoResult $result): array
    {
        return array_map(fn (ComprobantesDescuadradosCentroCostoEntry $entry): array => [
            $entry->issue->value, $entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->voucherNumber,
            $entry->date, $entry->description(), $entry->costCenter, $entry->debit, $entry->credit, $entry->reflectPage,
        ], $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3: string}>  $lines  account, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $concept = ''): void
    {
        $statement = $con->prepare('INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?)');
        $statement->bind_param('iisss', $number, $type, $date, $concept, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('sssddsii', $idComp, $line[0], $line[3], $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * A balanced February receipt, an unbalanced March receipt and payment,
     * a balanced March receipt, an annulled unbalanced March receipt and the
     * voucher types (one inactive).
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '5', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0), (3, 'Traslado', 'N', '1', 'S', '1', 0), (4, 'Inicial', 'N', '7', 'S', '5', 0)");

        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0, '01'], [self::SUPPLIERS, 0, 300, '01']]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0, '01'], [self::SUPPLIERS, 0, 200, '01']], concept: 'Abono');
        $this->voucher($con, 5, 3, '2026-03-10', [[self::BANK, 80, 0, '01'], [self::SUPPLIERS, 0, 80, '01']]);
        $this->voucher($con, 6, 1, '2026-03-11', [[self::BANK, 0, 100, '01']], concept: 'Pago');
        $this->voucher($con, 5, 4, '2026-03-10', [[self::BANK, 999, 0, '01']], '0');

        return $con;
    }

    public function test_the_transfer_liquidation_reflects_in_its_new_screen(): void
    {
        $pages = (new \ReflectionClassConstant(\Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\ComprobantesDescuadradosCentroCostoCalculator::class, 'REFLECT_PAGES'))->getValue();

        $this->assertSame('contabilidad/herramientas/liquidacion-transferencia/ver', $pages['28']);
        $this->assertSame('contabilidad/herramientas/liquidacion-ingresos-internos/ver', $pages['26']);
    }
}
