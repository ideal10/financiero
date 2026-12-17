<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierreResultados;

use Modules\Contabilidad\CierreResultados\CierreResultadosCriteria;
use Modules\Contabilidad\CierreResultados\CierreResultadosLine;
use Modules\Contabilidad\CierreResultados\CierreResultadosRecorder;
use Modules\Contabilidad\CierreResultados\ComprobanteCierreResultados;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

/**
 * The recorder saves the closing vouchers as cont-cierreresultados.php did.
 */
final class CierreResultadosRecorderTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_closing_voucher_is_the_next_type_13_dated_december_31_with_zero_totals(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (85, 13, '2024-12-31', '', 0, 0, 0, 0, '1'), (900, 5, '2024-12-31', '', 0, 0, 0, 0, '1')");

        $number = $this->record($con, ComprobanteCierreResultados::Closing, [
            new CierreResultadosLine('410507001', '1001', '01', 1000.0, 0.0),
            new CierreResultadosLine('590501001', '800100200', '01', 0.0, 1000.0),
        ]);

        $this->assertSame(86, $number);
        $this->assertSame(
            [['86', '13', '2025-12-31', 'CIERRE DE CUENTAS DE RESULTADOS VIGENCIA 2025', '0', '0', '0', '0', '1']],
            $con->query('SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab WHERE numerotipo = 86')->fetch_all(),
        );
        $this->assertSame([
            ['13 86', '410507001', '1001', '01', 'CIERRE DE CUENTAS DE RESULTADOS VIGENCIA 2025', '', '1000', '0', '1', '2025', '13', '86', '0', '0', '', null],
            ['13 86', '590501001', '800100200', '01', 'CIERRE DE CUENTAS DE RESULTADOS VIGENCIA 2025', '', '0', '1000', '1', '2025', '13', '86', '0', '0', '', null],
        ], $con->query('SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral, bodega_ubicacion FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_the_transfer_voucher_has_its_own_concept_and_line_description(): void
    {
        $con = $this->database();

        $number = $this->record($con, ComprobanteCierreResultados::Transfer, [new CierreResultadosLine('311001001', '800100200', '01', 0.0, 5.5), new CierreResultadosLine('590501001', '800100200', '01', 5.5, 0.0)]);

        $this->assertSame(1, $number);
        $this->assertSame('TRASLADO DE SALDOS DE CUENTAS DE UTILIDAD-PERDIDA VIGENCIA 2025', $con->query('SELECT concepto FROM comprobante_cab')->fetch_row()[0]);
        $this->assertSame(['TRASLADO SALDO VIGENCIA 2025', '5.5'], $con->query('SELECT detalle, valcredito FROM comprobante_det')->fetch_row());
    }

    public function test_a_voucher_with_no_lines_is_not_saved(): void
    {
        $con = $this->database();

        try {
            $this->record($con, ComprobanteCierreResultados::Transfer, []);
            $this->fail('A voucher without lines was saved.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteChangeRules::NO_LINES, $e->getMessage());
        }

        $this->assertSame([0, 0], [(int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], (int) $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
    }

    public function test_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2030-01-01'");

        $this->expectExceptionObject(new InvalidComprobanteWrite(WriteGuard::CLOSED_PERIOD));
        $this->record($con, ComprobanteCierreResultados::Transfer, [new CierreResultadosLine('1', '1001', '01', 1.0, 0.0), new CierreResultadosLine('2', '1001', '01', 0.0, 1.0)]);
    }

    public function test_a_line_that_cannot_be_saved_leaves_no_voucher(): void
    {
        $con = $this->database();
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        try {
            $this->record($con, ComprobanteCierreResultados::Closing, [new CierreResultadosLine('4', '1001', '01', 1.0, 0.0), new CierreResultadosLine('4', '1001', '0001', 0.0, 1.0)]);
            $this->fail('The line with a too long cost center was saved.');
        } catch (RuntimeException|\mysqli_sql_exception) {
        }

        $this->assertSame([0, 0], [(int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], (int) $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
    }

    /**
     * @param  list<CierreResultadosLine>  $lines
     */
    private function record(mysqli $con, ComprobanteCierreResultados $voucher, array $lines): int
    {
        return (new CierreResultadosRecorder($con))->record($voucher, new CierreResultadosCriteria('2025', '01'), $lines, WriteGuard::forUser(new PeriodoCerrado($con), '1001'));
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1001', '2020-01-01')");

        return $con;
    }
}
