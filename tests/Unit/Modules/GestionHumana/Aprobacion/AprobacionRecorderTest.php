<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Aprobacion;

use App\Pdf\Issuer;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\GestionHumana\Aprobacion\AprobacionEncontrada;
use Modules\GestionHumana\Aprobacion\AprobacionesSpreadsheet;
use Modules\GestionHumana\Aprobacion\AprobacionFinder;
use Modules\GestionHumana\Aprobacion\AprobacionPdf;
use Modules\GestionHumana\Aprobacion\AprobacionReader;
use Modules\GestionHumana\Aprobacion\AprobacionRecorder;
use Modules\GestionHumana\Aprobacion\AprobacionRepository;
use Modules\GestionHumana\Aprobacion\AprobacionSearch;
use Modules\GestionHumana\Aprobacion\PropuestaAprobacion;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AprobacionRecorderTest extends TestCase
{
    use TablasAprobacion;

    public function test_cada_empleado_queda_con_su_rp_y_su_comprobante(): void
    {
        $con = $this->tablasAprobacion();

        // Mayor que el de toda liquidación (90).
        $this->assertSame([91, 92], $this->aprobar($con, 5));

        $this->assertSame([
            ['91', '5', '2026-04-10', 'S', '201', '7', '11', '2026', '3', 'ABRIL 11-ANA RUIZ PAZ', '20'],
            ['92', '5', '2026-04-10', 'S', '201', '7', '12', '2026', '3', 'ABRIL 12-LUIS MORA', '21'],
        ], $this->filas($con, 'SELECT id_aprob, id_nom, fecha, estado, tipo_mov, id_cdp, tercero, vigencia, id_solicitud, descripcion, id_rp FROM humnomina_aprobado'));
        $this->assertSame([
            ['91', 'CAUSACION 91 MES Abril, 11-ANA RUIZ PAZ', '0', '0', '1'],
            ['92', 'CAUSACION 92 MES Abril, 12-LUIS MORA', '0', '0', '1'],
        ], $this->filas($con, 'SELECT numerotipo, concepto, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp = 4'));
        $this->assertSame([['P']], $this->filas($con, 'SELECT estado FROM humnomina WHERE id_nom = 5'));
        $auditado = $this->filas($con, "SELECT consecutivo, detalle FROM auditoria WHERE accion = 'crear'");
        $this->assertSame(['91', '92'], array_column($auditado, 0));
        $this->assertStringContainsString('LIBRANZA', $auditado[0][1]);
    }

    public function test_la_planilla_queda_con_una_a_nombre_del_tercero_de_su_rp(): void
    {
        $con = $this->tablasAprobacion();

        $this->assertSame([91], $this->aprobar($con, 6));

        $this->assertSame([['700', 'PLANILLA', '22']], $this->filas($con, 'SELECT tercero, descripcion, id_rp FROM humnomina_aprobado'));
        $this->assertSame([['CAUSACION 91 MES Abril']], $this->filas($con, 'SELECT concepto FROM comprobante_cab WHERE tipo_comp = 4'));
    }

    /** @param  class-string<\Throwable>  $excepcion */
    #[DataProvider('rechazos')]
    public function test_no_guarda_nada_si_algo_no_sirve(string $motivo, string $cambio = '', string $fecha = '2026-04-10', string $excepcion = InvalidLiquidacion::class): void
    {
        $con = $this->tablasAprobacion();
        $liquidacion = (new AprobacionRepository($this->throwawayConnection()))->porAprobar(5);
        if ($cambio !== '') {
            $con->query($cambio);
            $liquidacion = (new AprobacionRepository($this->throwawayConnection()))->porAprobar(5) ?? $liquidacion;
        }

        try {
            (new AprobacionRecorder($con))->aprobar($liquidacion, $fecha, $this->guardia($con), $this->auditoria());
            $this->fail('No lo rechazó.');
        } catch (InvalidLiquidacion | InvalidComprobanteWrite $e) {
            $this->assertInstanceOf($excepcion, $e);
            $this->assertStringContainsString($motivo, $e->getMessage());
        }
        $this->assertSame([['0', '0', '0']], $this->filas($con, 'SELECT (SELECT COUNT(*) FROM humnomina_aprobado), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)'));
    }

    /** @return iterable<string, array<string, string>> */
    public static function rechazos(): iterable
    {
        yield 'fecha que no existe' => ['motivo' => 'la fecha', 'fecha' => '2026-04-31'];
        yield 'antes del RP' => ['motivo' => 'menor a la fecha del RP', 'fecha' => '2026-04-09'];
        yield 'periodo cerrado' => ['motivo' => 'bloqueada', 'cambio' => "UPDATE dominios SET valor_final = '2026-05-01'", 'excepcion' => InvalidComprobanteWrite::class];
        yield 'otro usuario la aprobó' => ['motivo' => 'ya fue aprobada', 'cambio' => "UPDATE humnomina SET estado = 'P' WHERE id_nom = 5"];
        yield 'el segundo empleado no tiene RP' => ['motivo' => 'No hay RP para 12-LUIS MORA', 'cambio' => "UPDATE ccpetrp SET tercero = '13' WHERE tercero = '12'"];
        yield 'un pago sin cuenta' => ['motivo' => 'PRIMA, centro de costo 01', 'cambio' => "DELETE FROM conceptoscontables_det WHERE codigo = '06'"];
    }

    public function test_anula_con_su_comprobante_y_se_puede_volver_a_aprobar(): void
    {
        $con = $this->tablasAprobacion();
        $this->aprobar($con, 6);

        (new AprobacionRecorder($con))->anular(91, $this->guardia($con), $this->auditoria());

        $this->assertSame([['N', 'S', '0']], $this->filas($con, 'SELECT a.estado, n.estado, c.estado FROM humnomina_aprobado a JOIN humnomina n ON n.id_nom = a.id_nom JOIN comprobante_cab c ON c.numerotipo = a.id_aprob'));
        $this->assertStringContainsString('Activa → Anulada', $this->filas($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0]);
        $this->rechaza('ya está anulada', $con, 91);
        $this->assertSame([92], $this->aprobar($con, 6));
    }

    public function test_con_egreso_no_se_anula(): void
    {
        $con = $this->tablasAprobacion();
        $this->aprobar($con, 6);
        $con->query("INSERT INTO tesoegresosnomina VALUES (15, 91, 'S')");

        $this->rechaza('ya tiene el egreso 15', $con, 91);
        $con->query("UPDATE dominios SET valor_final = '2026-05-01'");
        $con->query("UPDATE tesoegresosnomina SET estado = 'N'");
        $this->expectException(InvalidComprobanteWrite::class);
        (new AprobacionRecorder($con))->anular(91, $this->guardia($con), $this->auditoria());
    }

    /** Reflejar una anulada la dejaba activa en Contabilidad. */
    public function test_reflejar_vuelve_a_escribir_su_comprobante(): void
    {
        $con = $this->tablasAprobacion();
        $this->aprobar($con, 5);
        $con->query("UPDATE conceptoscontables_det SET cuenta = '510155' WHERE cuenta = '510101'");
        $recorder = new AprobacionRecorder($con);

        $recorder->reflejar(91, $this->guardia($con), $this->auditoria());

        $this->assertSame([['0']], $this->filas($con, "SELECT COUNT(*) FROM comprobante_det WHERE numerotipo = 91 AND cuenta = '510101'"));
        $this->assertSame([['1']], $this->filas($con, "SELECT COUNT(*) FROM comprobante_det WHERE numerotipo = 91 AND cuenta = '510155'"));
        $this->assertSame([['CAUSACION 91 MES Abril, 11-ANA RUIZ PAZ', '1']], $this->filas($con, 'SELECT concepto, estado FROM comprobante_cab WHERE numerotipo = 91'));

        $recorder->anular(91, $this->guardia($con), $this->auditoria());
        $recorder->reflejar(91, $this->guardia($con), $this->auditoria());
        $this->assertSame([['0']], $this->filas($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 91'));
    }

    public function test_lo_que_quedaria_al_aprobar(): void
    {
        $con = $this->tablasAprobacion();
        $propuesta = new PropuestaAprobacion($this->throwawayConnection(), $con);

        $una = $propuesta->de(5, '2026-04-10');
        $this->assertSame([null, 1700.0, [['id' => 20, 'tercero' => '11', 'nombre' => 'ANA RUIZ PAZ', 'valor' => 1200.0], ['id' => 21, 'tercero' => '12', 'nombre' => 'LUIS MORA', 'valor' => 500.0]]], [$una['impedimento'], $una['total_rp'], $una['rps']]);
        $this->assertContains(['cuenta' => '510101', 'nombre' => 'Sueldos', 'debito' => 1000.0, 'credito' => 0.0], $una['contabilidad']);
        $this->assertContains(['cuenta' => '251101', 'nombre' => '', 'debito' => 0.0, 'credito' => 1410.0], $una['contabilidad']);

        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '06'");
        $this->assertStringContainsString('PRIMA', (string) $propuesta->de(5, '2026-04-10')['impedimento']);
        $this->assertStringContainsString('fecha del RP', (string) $propuesta->de(5, '2026-04-01')['impedimento']);
    }

    public function test_lee_busca_e_imprime(): void
    {
        $con = $this->tablasAprobacion();
        $this->aprobar($con, 5);
        (new AprobacionRecorder($con))->anular(92, $this->guardia($con), $this->auditoria());
        $con->query("INSERT INTO tesoegresosnomina VALUES (15, 91, 'S')");
        // Sin rubros: su código y su nombre son de CatalogoRubros, que ya tiene sus pruebas.
        $con->query('CREATE TABLE ccpetrp_detalle (id_cdpdetalle INT, vigencia VARCHAR(4), consvigencia INT, tipo_mov VARCHAR(3))');
        $db = $this->throwawayConnection();

        $una = (new AprobacionReader($db))->leer(91);
        $this->assertSame(['pagada', 15, 1110.0, 1200.0, 'ANA RUIZ PAZ', '2026-04'], [$una['estado'], $una['egreso'], $una['neto'], $una['valor'], $una['nombre'], $una['mes']]);
        $this->assertSame(1290.0 - 90.0, array_sum(array_column($una['contabilidad'], 'debito')));
        $this->assertSame(['anterior' => 91, 'siguiente' => null], (new AprobacionReader($db))->vecinos(92));

        $buscar = static fn (array $filtros): array => (new AprobacionFinder($db))->buscar(AprobacionSearch::fromInput($filtros));
        $numeros = static fn (array $filtros): array => array_map(static fn (AprobacionEncontrada $una): int => $una->numero, $buscar($filtros)['aprobaciones']);
        $this->assertSame([92, 91], $numeros([]));
        $this->assertSame(['anulada' => ['count' => 1, 'amount' => 500.0], 'pagada' => ['count' => 1, 'amount' => 1200.0]], $buscar([])['estados']);
        $this->assertSame([[91], [91], [92], [91], []], [$numeros(['numero' => '91', 'estado' => 'anulada']), $numeros(['texto' => 'ruiz', 'fecha_inicial' => '2030-01-01']), $numeros(['rp' => '21']), $numeros(['valor' => '1200']), $numeros(['fecha_inicial' => '2030-01-01'])]);

        $excel = (new AprobacionesSpreadsheet(new Issuer('Alcaldía', '800'), AprobacionSearch::fromInput([]), $buscar([])['aprobaciones'], '21/12/2026'))->build();
        $this->assertStringContainsString('ANA RUIZ PAZ', json_encode($excel->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $this->assertStringStartsWith('%PDF', (new AprobacionPdf(new Issuer('Alcaldía', '800'), $una))->render()->Output('', 'S'));
    }

    /** @return list<int> */
    private function aprobar(mysqli $con, int $nomina): array
    {
        return (new AprobacionRecorder($con))->aprobar((new AprobacionRepository($this->throwawayConnection()))->porAprobar($nomina), '2026-04-10', $this->guardia($con), $this->auditoria());
    }

    private function rechaza(string $motivo, mysqli $con, int $numero): void
    {
        try {
            (new AprobacionRecorder($con))->anular($numero, $this->guardia($con), $this->auditoria());
            $this->fail('No lo rechazó.');
        } catch (InvalidLiquidacion $e) {
            $this->assertStringContainsString($motivo, $e->getMessage());
        }
    }
}
