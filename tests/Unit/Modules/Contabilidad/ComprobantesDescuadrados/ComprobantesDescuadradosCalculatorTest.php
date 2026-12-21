<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComprobantesDescuadrados;

use Modules\Contabilidad\ComprobantesDescuadrados\DescuadreComprobante;
use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCalculator;
use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCriteria;
use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosEntry;
use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosResult;
use InvalidArgumentException;
use Illuminate\Database\Connection;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-compdescuadrados.php, quirks included; each
 * quirk has its own test so a later fix is a deliberate change.
 */
final class ComprobantesDescuadradosCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_the_unbalanced_vouchers_of_the_period_with_the_totals(): void
    {
        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-03-01', '2026-03-31'));

        $this->assertSame([
            ['unbalanced', 'Recibo', '5', '2', '2', '2026-03-10', 'Abono', 250.0, 200.0, 'contabilidad/herramientas/reflejar/recibo-caja/ver'],
            ['unbalanced', 'Egreso', '6', '3', '1', '2026-03-11', 'Pago', 0.0, 100.0, 'cont-girarcheques-reflejar.php'],
        ], $this->rows($result));
        $this->assertSame([250.0, 300.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_balanced_annulled_and_other_dates_do_not_count(): void
    {
        $this->assertSame([], $this->calculate(new ComprobantesDescuadradosCriteria('2026-02-01', '2026-02-28'))->entries);
    }

    public function test_debits_and_credits_are_compared_rounded_to_cents(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 20, '2026-04-01', [[self::BANK, 100.004, 0], [self::SUPPLIERS, 0, 100]]);
        $this->voucher($con, 5, 21, '2026-04-01', [[self::BANK, 100.006, 0], [self::SUPPLIERS, 0, 100]]);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-04-01', '2026-04-01'), $con);

        $this->assertSame(['21'], array_map(fn (ComprobantesDescuadradosEntry $entry): string => $entry->voucherNumber, $result->entries));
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

    public function test_a_type_with_no_reflect_page_keeps_the_page_of_the_voucher_before_it(): void
    {
        $con = $this->database();
        $this->voucher($con, 1, 1, '2026-05-01', [[self::BANK, 10, 0]]);
        $this->voucher($con, 6, 9, '2026-05-01', [[self::BANK, 10, 0]]);
        $this->voucher($con, 7, 1, '2026-05-01', [[self::BANK, 10, 0]]);

        $pages = array_map(fn (ComprobantesDescuadradosEntry $entry): ?string => $entry->reflectPage, $this->calculate(new ComprobantesDescuadradosCriteria('2026-05-01', '2026-05-01'), $con)->entries);

        $this->assertSame(['', 'cont-girarcheques-reflejar.php', 'cont-girarcheques-reflejar.php'], $pages);
    }

    public function test_a_type_with_no_row_has_no_name_and_does_not_open_the_voucher(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 4, '2026-05-02', [[self::BANK, 1, 0]]);

        $entry = $this->calculate(new ComprobantesDescuadradosCriteria('2026-05-02', '2026-05-02'), $con)->entries[0];

        $this->assertSame(['', '', ''], [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory]);
    }

    public function test_the_blank_account_and_no_lines_checks_never_find_a_voucher(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 30, '2026-06-01', [[self::BANK, 40, 0], ['', 0, 40]]);
        $this->voucher($con, 6, 31, '2026-06-01', []);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-06-01', '2026-06-01'), $con);

        $this->assertSame([[], 0.0, 0.0], [$result->entries, $result->totalDebits, $result->totalCredits]);
    }

    public function test_an_unbalanced_voucher_with_a_blank_account_comes_only_as_unbalanced(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 31, '2026-06-02', [[self::BANK, 40, 0], ['', 0, 30]]);

        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2026-06-02', '2026-06-02'), $con);

        $this->assertSame([DescuadreComprobante::Unbalanced], array_map(fn (ComprobantesDescuadradosEntry $entry): DescuadreComprobante => $entry->issue, $result->entries));
        $this->assertSame([40.0, 30.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_each_kind_of_row_describes_itself_as_the_legacy_screen_did(): void
    {
        $row = fn (DescuadreComprobante $issue, string $status = ''): string => (new ComprobantesDescuadradosEntry($issue, '', '', '', '1', '2026-06-01', 'Ajuste', 0.0, 0.0, status: $status))->description();

        $this->assertSame('Ajuste', $row(DescuadreComprobante::Unbalanced));
        $this->assertSame("Ajuste - CUENTA NO EXISTE ''", $row(DescuadreComprobante::BlankAccount));
        $this->assertSame('EL COMPROBANTE NO TIENE MOVIMIENTOS - Estado: ACTIVO', $row(DescuadreComprobante::NoLines, '1'));
        $this->assertSame('EL COMPROBANTE NO TIENE MOVIMIENTOS - Estado: PASIVO', $row(DescuadreComprobante::NoLines, '0'));
    }

    public function test_the_rows_come_by_voucher_type_and_number(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 2, '2026-05-04', [[self::BANK, 1, 0]]);
        $this->voucher($con, 5, 9, '2026-05-05', [[self::BANK, 1, 0]]);
        $this->voucher($con, 5, 8, '2026-05-06', [[self::BANK, 1, 0]]);

        $numbers = array_map(fn (ComprobantesDescuadradosEntry $entry): string => $entry->voucherTypeCode.'-'.$entry->voucherNumber, $this->calculate(new ComprobantesDescuadradosCriteria('2026-05-04', '2026-05-06'), $con)->entries);

        $this->assertSame(['5-8', '5-9', '6-2'], $numbers);
    }

    public function test_the_active_voucher_types_come_by_name(): void
    {
        $this->assertSame(
            [['code' => '6', 'name' => 'Egreso'], ['code' => '5', 'name' => 'Recibo']],
            (new ComprobantesDescuadradosCalculator($this->connection()))->voucherTypes(),
        );
    }

    public function test_an_empty_period_gives_an_empty_report(): void
    {
        $result = $this->calculate(new ComprobantesDescuadradosCriteria('2030-01-01', '2030-01-31'));

        $this->assertSame([[], 0.0, 0.0], [$result->entries, $result->totalDebits, $result->totalCredits]);
    }

    public function test_the_criteria_need_y_m_d_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ComprobantesDescuadradosCriteria('01/03/2026', '2026-03-31');
    }

    public function test_the_criteria_refuse_a_voucher_type_that_is_not_a_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ComprobantesDescuadradosCriteria('2026-03-01', '2026-03-31', '5%');
    }

    private function calculate(ComprobantesDescuadradosCriteria $criteria, ?mysqli $con = null): ComprobantesDescuadradosResult
    {
        $con ??= $this->database();

        return (new ComprobantesDescuadradosCalculator($this->throwawayConnection()))->calculate($criteria);
    }

    /**
     * @return list<list<float|string|null>>
     */
    private function rows(ComprobantesDescuadradosResult $result): array
    {
        return array_map(fn (ComprobantesDescuadradosEntry $entry): array => $this->row($entry), $result->entries);
    }

    /**
     * @return list<float|string|null>
     */
    private function row(ComprobantesDescuadradosEntry $entry): array
    {
        return [
            $entry->issue->value, $entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->voucherNumber,
            $entry->date, $entry->description(), $entry->debit, $entry->credit, $entry->reflectPage,
        ];
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $concept = ''): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?)");
        $statement->bind_param('iisss', $number, $type, $date, $concept, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('ssddsii', $idComp, $line[0], $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * A balanced February receipt, an unbalanced March receipt and payment,
     * a balanced March receipt, an annulled unbalanced March receipt and the
     * voucher types (one inactive).
     */
    private function connection(): Connection
    {
        $this->database();

        return $this->throwawayConnection();
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '5', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0), (3, 'Traslado', 'N', '1', 'S', '1', 0), (4, 'Inicial', 'N', '7', 'S', '5', 0)");

        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0], [self::SUPPLIERS, 0, 300]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0], [self::SUPPLIERS, 0, 200]], concept: 'Abono');
        $this->voucher($con, 5, 3, '2026-03-10', [[self::BANK, 80, 0], [self::SUPPLIERS, 0, 80]]);
        $this->voucher($con, 6, 1, '2026-03-11', [[self::BANK, 0, 100]], concept: 'Pago');
        $this->voucher($con, 5, 4, '2026-03-10', [[self::BANK, 999, 0]], '0');

        return $con;
    }

    public function test_the_transfer_liquidation_reflects_in_its_new_screen(): void
    {
        $pages = (new \ReflectionClassConstant(\Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCalculator::class, 'REFLECT_PAGES'))->getValue();

        $this->assertSame('contabilidad/herramientas/liquidacion-transferencia/ver', $pages['28']);
        $this->assertSame('contabilidad/herramientas/liquidacion-ingresos-internos/ver', $pages['26']);
    }
}
