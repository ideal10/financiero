<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Audit\AuditContext;
use Modules\Contabilidad\Comprobante\ClosedPeriod;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\Liquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionAnnulment;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use Modules\Tesoreria\BienesServicios\LiquidacionRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class LiquidacionAnnulmentTest extends TestCase
{
    use SettlementTables;

    public function test_it_annuls_the_settlement_with_its_voucher_and_no_other(): void
    {
        $con = $this->database();

        $this->annul($con, '1');

        $this->assertSame([['1', 'N'], ['2', 'S']], $con->query('SELECT id_recaudo, estado FROM tesobienesservicios ORDER BY id_recaudo')->fetch_all());
        $this->assertSame([['1', '0'], ['2', '1']], $con->query('SELECT numerotipo, estado FROM comprobante_cab ORDER BY numerotipo')->fetch_all());
        $this->assertSame([['1', '0', '2'], ['2', '1', '2']], $con->query('SELECT numerotipo, estado, COUNT(*) FROM comprobante_det GROUP BY numerotipo, estado ORDER BY numerotipo')->fetch_all());
        $detail = $con->query("SELECT detalle FROM auditoria WHERE accion = 'anular' AND consecutivo = '1'")->fetch_row()[0];
        $this->assertStringContainsString('Estado|Activa → Anulada', $detail);
        $this->assertStringContainsString('Comprobante contable|41 - 1: Activo → Anulado', $detail);
    }

    public function test_a_closed_period_annuls_neither(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        $this->assertRefused($con, '1', ClosedPeriod::class, WriteGuard::CLOSED_PERIOD);
    }

    public function test_a_settlement_without_voucher_is_annulled_even_in_a_closed_period(): void
    {
        $con = $this->database('2');
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        $this->annul($con, '1');

        $this->assertSame('N', $con->query('SELECT estado FROM tesobienesservicios WHERE id_recaudo = 1')->fetch_row()[0]);
        $this->assertStringContainsString('Comprobante contable|No tenía', $con->query('SELECT detalle FROM auditoria')->fetch_row()[0]);
    }

    public function test_a_collected_annulled_or_missing_settlement_is_refused(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (4, 2, 'N'), (5, 1, 'S')");

        $this->assertRefused($con, '1', InvalidLiquidacion::class, 'La liquidación 1 ya tiene el recaudo 5 y no se puede anular.');
        $this->assertRefused($con, '99', InvalidLiquidacion::class, 'La liquidación 99 no existe.');

        $this->annul($con, '2');
        $this->expectExceptionObject(new InvalidLiquidacion('La liquidación 2 ya está anulada.'));
        $this->annul($con, '2');
    }

    /**
     * @param  class-string<\Throwable>  $class
     */
    private function assertRefused(mysqli $con, string $number, string $class, string $message): void
    {
        try {
            $this->annul($con, $number);
            $this->fail("Se anuló la liquidación {$number}.");
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->assertSame([$class, $message], [$e::class, $e->getMessage()]);
        }
        $this->assertSame([['2', '2', '0']], $con->query("SELECT (SELECT COUNT(*) FROM tesobienesservicios WHERE estado = 'S'), (SELECT COUNT(*) FROM comprobante_cab WHERE estado = '1'), (SELECT COUNT(*) FROM auditoria)")->fetch_all());
    }

    private function annul(mysqli $con, string $number): void
    {
        (new LiquidacionAnnulment($con))->annul($number, WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), new AuditContext(4, 1922, 1, '10.0.0.1', '2026-03-21 08:00:00'));
    }

    /** Dos liquidaciones, 1 y 2, guardadas como lo hace la pantalla. */
    private function database(string $causation = '1'): mysqli
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01', '')");
        $this->conceptAccount($con, 'C', '03', '410', false);
        $this->conceptAccount($con, 'C', '03', '130', true);
        $line = LiquidacionLine::calculate('01', 'SOFTWARE', '01', '', '1000', '', '03', $causation, false, null);
        $recorder = new LiquidacionRecorder($con, new PeriodoCerrado($con), new LiquidacionCatalog($con));
        foreach ([1, 2] as $number) {
            $this->assertSame($number, $recorder->record(new Liquidacion('2026-03-10', '2026', $causation, '01', 'venta', '900', [$line], []), 'jdoe'));
        }

        return $con;
    }
}
