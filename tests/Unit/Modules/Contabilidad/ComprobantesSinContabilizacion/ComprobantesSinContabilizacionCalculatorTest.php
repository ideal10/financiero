<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComprobantesSinContabilizacion;

use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionCalculator;
use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionCriteria;
use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionEntry;
use InvalidArgumentException;
use Illuminate\Database\Connection;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-comprobantessincontabilizacion.php, quirks
 * included; each quirk has its own test so a later fix is a deliberate change.
 */
final class ComprobantesSinContabilizacionCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_the_active_vouchers_of_the_period_with_no_lines(): void
    {
        $this->assertSame([
            ['Recibo', '5', '2', '2', '2026-03-10', 'Sin lineas', 'contabilidad/herramientas/reflejar/recibo-caja/ver'],
            ['Egreso', '6', '3', '7', '2026-03-12', 'Pago', 'cont-girarcheques-reflejar.php'],
        ], $this->rows($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-03-01', '2026-03-31'))));
    }

    public function test_vouchers_with_lines_annulled_or_of_other_dates_do_not_count(): void
    {
        $this->assertSame([], $this->calculate(new ComprobantesSinContabilizacionCriteria('2026-02-01', '2026-02-28')));
    }

    public function test_a_line_of_another_status_still_counts_as_a_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 30, '2026-04-01', [[self::BANK, 10, 10]], lineStatus: 'N');

        $this->assertSame([], $this->calculate(new ComprobantesSinContabilizacionCriteria('2026-04-01', '2026-04-01'), $con));
    }

    public function test_the_vouchers_that_need_no_posting_are_left_out_by_the_start_of_their_concept(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 31, '2026-04-02', [], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - nota');
        $this->voucher($con, 5, 32, '2026-04-02', [], concept: 'Nota: ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE');

        $numbers = $this->numbers($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-04-02', '2026-04-02'), $con));

        $this->assertSame(['5-32'], $numbers);
    }

    public function test_the_voucher_type_is_compared_as_a_number(): void
    {
        $this->assertSame(['5-2'], $this->numbers($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-03-01', '2026-03-31', '5'))));
        $this->assertSame(['5-2'], $this->numbers($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-03-01', '2026-03-31', '05'))));
    }

    public function test_the_receipt_916_exclusion_leaves_out_every_receipt_and_every_voucher_numbered_916(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 916, '2026-03-13', []);
        $this->voucher($con, 6, 917, '2026-03-13', []);

        $criteria = fn (bool $excludes): ComprobantesSinContabilizacionCriteria => new ComprobantesSinContabilizacionCriteria('2026-03-01', '2026-03-31', excludesReceipt916: $excludes);

        $this->assertSame(['5-2', '6-7', '6-916', '6-917'], $this->numbers($this->calculate($criteria(false), $con)));
        $this->assertSame(['6-7', '6-917'], $this->numbers($this->calculate($criteria(true), $con)));
    }

    public function test_a_type_with_no_reflect_page_has_none(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tipo_comprobante VALUES (5, 'Contable', 'S', '16', 'S', '4', 0)");
        $this->voucher($con, 16, 1, '2026-05-01', []);

        $this->assertSame([['Contable', '16', '4', '1', '2026-05-01', '', '']], $this->rows($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-05-01', '2026-05-01'), $con)));
    }

    public function test_a_type_with_no_row_has_no_name_and_does_not_open_the_voucher(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 4, '2026-05-02', []);

        $this->assertSame([['', '', '', '4', '2026-05-02', '', '']], $this->rows($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-05-02', '2026-05-02'), $con)));
    }

    public function test_the_type_name_is_found_by_the_code_as_a_number(): void
    {
        $con = $this->database();
        $con->query("UPDATE tipo_comprobante SET codigo = '06' WHERE codigo = '6'");

        $entry = $this->calculate(new ComprobantesSinContabilizacionCriteria('2026-03-12', '2026-03-12'), $con)[0];

        $this->assertSame(['Egreso', '6', '3'], [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory]);
    }

    public function test_a_type_whose_category_is_not_a_number_does_not_open_the_voucher(): void
    {
        $con = $this->database();
        $con->query("UPDATE tipo_comprobante SET id_cat = 'A' WHERE codigo = '6'");

        $entry = $this->calculate(new ComprobantesSinContabilizacionCriteria('2026-03-12', '2026-03-12'), $con)[0];

        $this->assertSame(['Egreso', '', ''], [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory]);
    }

    public function test_the_rows_come_by_voucher_type_and_number(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 2, '2026-05-04', []);
        $this->voucher($con, 5, 9, '2026-05-05', []);
        $this->voucher($con, 5, 8, '2026-05-06', []);

        $this->assertSame(['5-8', '5-9', '6-2'], $this->numbers($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-05-04', '2026-05-06'), $con)));
    }

    public function test_the_zero_vouchers_list_only_one_voucher_with_a_zero_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 40, '2026-06-01', [[self::BANK, 0, 0]]);
        $this->voucher($con, 6, 41, '2026-06-01', [[self::BANK, 0, 0], [self::SUPPLIERS, 0, 0]]);

        $entries = $this->calculate(new ComprobantesSinContabilizacionCriteria('2026-06-01', '2026-06-01', zeroVouchers: true), $con);

        $this->assertCount(1, $entries);
        $this->assertContains($this->numbers($entries)[0], ['5-40', '6-41']);
    }

    public function test_a_zero_voucher_may_have_other_lines_with_amounts(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 42, '2026-06-02', [[self::BANK, 50, 0], [self::SUPPLIERS, 0, 50], ['', 0, 0]], concept: 'Pago');

        $this->assertSame(
            [['Egreso', '6', '3', '42', '2026-06-02', 'Pago', 'cont-girarcheques-reflejar.php']],
            $this->rows($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-06-02', '2026-06-02', zeroVouchers: true), $con)),
        );
    }

    public function test_the_zero_vouchers_leave_out_the_vouchers_with_no_lines_and_with_no_zero_line(): void
    {
        $this->assertSame([], $this->calculate(new ComprobantesSinContabilizacionCriteria('2026-02-01', '2026-03-31', zeroVouchers: true)));
    }

    public function test_the_zero_vouchers_take_the_type_the_exclusions_and_the_concept_filter(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 43, '2026-06-03', [[self::BANK, 0, 0]]);
        $this->voucher($con, 6, 916, '2026-06-03', [[self::BANK, 0, 0]]);
        $this->voucher($con, 6, 44, '2026-06-03', [[self::BANK, 0, 0]], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE');

        $zero = fn (string $type, bool $excludes): array => $this->numbers($this->calculate(new ComprobantesSinContabilizacionCriteria('2026-06-03', '2026-06-03', $type, true, $excludes), $con));

        $this->assertSame(['5-43'], $zero('5', false));
        $this->assertSame(['6-916'], $zero('6', false));
        $this->assertSame([], $zero('', true));
    }

    public function test_the_active_voucher_types_come_by_name(): void
    {
        $this->assertSame(
            [['code' => '6', 'name' => 'Egreso'], ['code' => '5', 'name' => 'Recibo']],
            (new ComprobantesSinContabilizacionCalculator($this->connection()))->voucherTypes(),
        );
    }

    public function test_the_criteria_need_y_m_d_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ComprobantesSinContabilizacionCriteria('01/03/2026', '2026-03-31');
    }

    public function test_the_criteria_refuse_a_voucher_type_that_is_not_a_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ComprobantesSinContabilizacionCriteria('2026-03-01', '2026-03-31', '5%');
    }

    /**
     * @return list<ComprobantesSinContabilizacionEntry>
     */
    private function calculate(ComprobantesSinContabilizacionCriteria $criteria, ?mysqli $con = null): array
    {
        $con ??= $this->database();

        return (new ComprobantesSinContabilizacionCalculator($this->throwawayConnection()))->calculate($criteria);
    }

    /**
     * @param  list<ComprobantesSinContabilizacionEntry>  $entries
     * @return list<list<string>>
     */
    private function rows(array $entries): array
    {
        return array_map(fn (ComprobantesSinContabilizacionEntry $entry): array => [
            $entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->voucherNumber,
            $entry->date, $entry->concept, $entry->reflectPage,
        ], $entries);
    }

    /**
     * @param  list<ComprobantesSinContabilizacionEntry>  $entries
     * @return list<string>
     */
    private function numbers(array $entries): array
    {
        return array_map(fn (ComprobantesSinContabilizacionEntry $entry): string => $entry->voucherTypeCode.'-'.$entry->voucherNumber, $entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $concept = '', string $lineStatus = 'S'): void
    {
        $statement = $con->prepare('INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?)');
        $statement->bind_param('iisss', $number, $type, $date, $concept, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, ?, ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('ssddssii', $idComp, $line[0], $line[1], $line[2], $lineStatus, $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * A February receipt with lines, a March receipt and payment with no
     * lines, a March receipt with lines, an annulled March receipt with no
     * lines and the voucher types (one inactive).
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
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '5', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0), (3, 'Traslado', 'N', '1', 'S', '1', 0)");

        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0], [self::SUPPLIERS, 0, 300]]);
        $this->voucher($con, 5, 2, '2026-03-10', [], concept: 'Sin lineas');
        $this->voucher($con, 5, 3, '2026-03-10', [[self::BANK, 80, 0], [self::SUPPLIERS, 0, 80]]);
        $this->voucher($con, 6, 7, '2026-03-12', [], concept: 'Pago');
        $this->voucher($con, 5, 4, '2026-03-10', [], '0');

        return $con;
    }

    public function test_the_transfer_liquidation_reflects_in_its_new_screen(): void
    {
        $pages = (new \ReflectionClassConstant(\Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionCalculator::class, 'REFLECT_PAGES'))->getValue();

        $this->assertSame('contabilidad/herramientas/liquidacion-transferencia/ver', $pages['28']);
        $this->assertSame('contabilidad/herramientas/liquidacion-ingresos-internos/ver', $pages['26']);
    }
}
