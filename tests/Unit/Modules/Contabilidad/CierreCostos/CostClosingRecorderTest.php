<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierreCostos;

use Modules\Contabilidad\CierreCostos\CostClosingCriteria;
use Modules\Contabilidad\CierreCostos\CostClosingLine;
use Modules\Contabilidad\CierreCostos\CostClosingRecorder;
use Modules\Contabilidad\CierreCostos\CostClosingVoucher;
use Modules\Contabilidad\ClosedPeriod;
use Modules\Contabilidad\Comprobante\InvalidVoucherWrite;
use Modules\Contabilidad\Comprobante\VoucherChangeRules;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

/**
 * The recorder saves the cost closing vouchers as cont-cierrecostos.php did.
 */
final class CostClosingRecorderTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_closing_voucher_is_the_next_type_31_dated_on_the_last_day_of_the_month_with_zero_totals(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (85, 31, '2024-12-31', '', 0, 0, 0, 0, '1'), (900, 13, '2024-12-31', '', 0, 0, 0, 0, '1')");

        $number = $this->record($con, CostClosingVoucher::Closing, [
            new CostClosingLine('750295001', '800100200', '01', 1000.0, 0.0),
            new CostClosingLine('750201001', '1001', '01', 0.0, 1000.0),
        ]);

        $this->assertSame(86, $number);
        $this->assertSame(
            [['86', '31', '2024-02-29', 'CIERRE DE COSTOS VIGENCIA 2024 02', '0', '0', '0', '0', '1']],
            $con->query('SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab WHERE numerotipo = 86')->fetch_all(),
        );
        $this->assertSame([
            ['31 86', '750295001', '800100200', '01', 'CIERRE DE COSTOS VIGENCIA 2024  02', '', '1000', '0', '1', '2024', '31', '86', '0', '0', '', null],
            ['31 86', '750201001', '1001', '01', 'CIERRE DE COSTOS VIGENCIA 2024  02', '', '0', '1000', '1', '2024', '31', '86', '0', '0', '', null],
        ], $con->query('SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral, bodega_ubicacion FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_the_transfer_voucher_has_its_own_concept_and_line_description(): void
    {
        $con = $this->database();

        $number = $this->record($con, CostClosingVoucher::Transfer, [new CostClosingLine('636002001', '800100200', '01', 5.5, 0.0), new CostClosingLine('750201001', '800100200', '01', 0.0, 5.5)]);

        $this->assertSame(1, $number);
        $this->assertSame('CIERRE DE COSTOS TRASLADO DE SALDOS DE COSTOS DE CUENTAS VIGENCIA 2024 02', $con->query('SELECT concepto FROM comprobante_cab')->fetch_row()[0]);
        $this->assertSame(['CIERRE DE COSTOS TRASLADO SALDO VIGENCIA 2024 02', '5.5'], $con->query('SELECT detalle, valdebito FROM comprobante_det')->fetch_row());
    }

    public function test_a_voucher_with_no_lines_is_not_saved(): void
    {
        $con = $this->database();

        try {
            $this->record($con, CostClosingVoucher::Transfer, []);
            $this->fail('A voucher without lines was saved.');
        } catch (InvalidVoucherWrite $e) {
            $this->assertSame(VoucherChangeRules::NO_LINES, $e->getMessage());
        }

        $this->assertSame([0, 0], [(int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], (int) $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
    }

    public function test_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2030-01-01'");

        $this->expectExceptionObject(new InvalidVoucherWrite(WriteGuard::CLOSED_PERIOD));
        $this->record($con, CostClosingVoucher::Transfer, [new CostClosingLine('1', '1001', '01', 1.0, 0.0), new CostClosingLine('2', '1001', '01', 0.0, 1.0)]);
    }

    public function test_a_line_that_cannot_be_saved_leaves_no_voucher(): void
    {
        $con = $this->database();
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        try {
            $this->record($con, CostClosingVoucher::Closing, [new CostClosingLine('7502', '1001', '01', 1.0, 0.0), new CostClosingLine('7502', '1001', '0001', 0.0, 1.0)]);
            $this->fail('The line with a too long cost center was saved.');
        } catch (RuntimeException|\mysqli_sql_exception) {
        }

        $this->assertSame([0, 0], [(int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], (int) $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
    }

    /**
     * @param  list<CostClosingLine>  $lines
     */
    private function record(mysqli $con, CostClosingVoucher $voucher, array $lines): int
    {
        return (new CostClosingRecorder($con))->record($voucher, new CostClosingCriteria('2024', 2), $lines, WriteGuard::forUser(new ClosedPeriod($con), '1001'));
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
