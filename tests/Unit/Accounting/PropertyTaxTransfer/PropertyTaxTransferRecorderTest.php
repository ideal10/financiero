<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\PropertyTaxTransfer;

use App\Accounting\PropertyTaxTransfer\PropertyTaxTransferCriteria;
use App\Accounting\PropertyTaxTransfer\PropertyTaxTransferLine;
use App\Accounting\PropertyTaxTransfer\PropertyTaxTransferRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

/**
 * The recorder saves the transfer voucher as cont-cierrepredial.php did.
 */
final class PropertyTaxTransferRecorderTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_voucher_is_the_next_type_13_dated_december_31_with_zero_totals(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (85, 13, '2024-12-31', '', 0, 0, 0, 0, '1'), (900, 5, '2024-12-31', '', 0, 0, 0, 0, '1')");

        $number = $this->record($con, [
            new PropertyTaxTransferLine('13100701', '1001', '01', 1000.0, 0.0),
            new PropertyTaxTransferLine('13050701', '1001', '01', 0.0, 1000.0),
        ]);

        $this->assertSame(86, $number);
        $this->assertSame(
            [['86', '13', '2025-12-31', 'TRASLADO SALDOS PREDIAL Y BOMBERIL VIGENCIA 2025', '0', '0', '0', '0', '1']],
            $con->query('SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab WHERE numerotipo = 86')->fetch_all(),
        );
        $this->assertSame([
            ['13 86', '13100701', '1001', '01', 'TRASLADO SALDO VIGENCIA 2025', '', '1000', '0', '1', '2025', '13', '86', '0', '0', '', null],
            ['13 86', '13050701', '1001', '01', 'TRASLADO SALDO VIGENCIA 2025', '', '0', '1000', '1', '2025', '13', '86', '0', '0', '', null],
        ], $con->query('SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral, bodega_ubicacion FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_the_first_voucher_is_number_1(): void
    {
        $this->assertSame(1, $this->record($this->database(), []));
    }

    public function test_a_voucher_with_no_lines_is_saved_all_the_same(): void
    {
        $con = $this->database();

        $this->record($con, []);

        $this->assertSame([1, 0], [(int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], (int) $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
    }

    public function test_a_line_that_cannot_be_saved_leaves_no_voucher(): void
    {
        $con = $this->database();
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        try {
            $this->record($con, [new PropertyTaxTransferLine('13050701', '1001', '01', 1.0, 0.0), new PropertyTaxTransferLine('13050701', '1001', '0001', 0.0, 1.0)]);
            $this->fail('The line with a too long cost center was saved.');
        } catch (RuntimeException|\mysqli_sql_exception) {
        }

        $this->assertSame([0, 0], [(int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], (int) $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
    }

    /**
     * @param  list<PropertyTaxTransferLine>  $lines
     */
    private function record(mysqli $con, array $lines): int
    {
        return (new PropertyTaxTransferRecorder($con))->record(new PropertyTaxTransferCriteria('2025', '01'), $lines);
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        return $con;
    }
}
