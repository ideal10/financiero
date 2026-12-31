<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\PlanillaAportes;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Pago\PagoRecorder;
use Modules\GestionHumana\Pago\PropuestaPago;
use Modules\GestionHumana\PlanillaAportes\PlanillaReader;
use Modules\GestionHumana\PlanillaAportes\PlanillaRecorder;
use Modules\GestionHumana\PlanillaAportes\PropuestaPlanilla;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Pago\TablasPago;

/** La planilla del pago 1, de junio de 2026: ANA ascendió y LUIS tuvo dos contratos. */
final class PlanillaRecorderTest extends TestCase
{
    use TablasPago;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->pagosDatabase();
        (new PagoRecorder($this->db))->crear(60, false, '2026-06-30', (new PropuestaPago($this->db))->de(60, false)['filas'], $this->auditoria());
    }

    public function test_guarda_lo_que_falta_despues_de_lo_descontado(): void
    {
        $id = $this->crear();

        $this->assertEquals(['2026-07-02', 7, '2026', 'S', 0, 'Planilla para pagos 1', 2, '01'], array_values((array) $this->db->table('humnomina')->where('id_nom', $id)->first(['fecha', 'mes', 'vigencia', 'estado', 'novedad_id', 'descripcion', 'tipo', 'cc'])));
        $this->assertEquals([[$id, 1, 'S']], $this->filas('humnomina_planilla_det', 'id_planilla', 'id_nom', 'estado'));
        $this->assertEquals([[1, 0, 'S'], [$id, 0, 'S']], $this->filas('hum_nom_cdp_rp', 'nomina', 'solicitud', 'estado'));

        $filas = $this->planillas()->filas($id);
        $ana = array_values(array_filter($filas, static fn (array $fila): bool => $fila['documento'] === '10'));
        // 4.500.000: salud 12,5 % y pensión 16 %. Se le descontó el 4 % en cada una, y sus dos sueldos quedan en una fila.
        $this->assertEquals([[4_500_000, 180_000, 382_500, 562_500, 180_000, 540_000, 720_000]], array_map(static fn (array $fila): array => [$fila['valor_ibc'], $fila['valor_salud_empleado'], $fila['valor_salud_empresa'], $fila['valor_total_salud'], $fila['valor_pension_empleado'], $fila['valor_pension_empresa'], $fila['valor_total_pension']], $ana));
        foreach ($filas as $fila) {
            $this->assertEquals($fila['valor_neto'] + $fila['valor_empleado'], $fila['resultado']);
        }
        // Lo devengado y lo descontado están en el pago.
        $this->assertEquals([0, 0, 0, 0], array_values((array) $this->db->table('humnomina_det')->where('id_nom', $id)->selectRaw('SUM(devendias) a, SUM(salud) b, SUM(pension) c, SUM(totaldeduc) d')->first()));
    }

    public function test_cada_contrato_lleva_su_arl_y_su_presupuesto(): void
    {
        $id = $this->crear();

        $this->assertEquals(
            [['1', '860', '1.2', 'F', ''], ['2', '860', '1.2', 'F', ''], ['5', '899', '3.4', 'I', '2024-BPIN']],
            array_values($this->db->table('humnomina_det')->where('id_nom', $id)->where('tipopago', '01')->orderBy('id')->get(['idfuncionario', 'tercero_arl', 'fuente', 'ptto_salario', 'bpin'])->map(static fn (object $fila): array => array_values((array) $fila))->all()),
        );
    }

    public function test_deja_de_ofrecer_el_pago_y_al_anular_lo_libera(): void
    {
        $this->assertSame([[1, '2026-06', true]], $this->disponibles());
        $id = $this->crear();
        $this->assertSame([], $this->disponibles());
        $this->rechaza('ya está en otra planilla', fn (): int => $this->crear());

        $this->recorder()->anular($id, $this->auditoria());

        $this->assertSame([[1, '2026-06', true]], $this->disponibles());
        $this->assertEquals([[$id, 1, 'N']], $this->filas('humnomina_planilla_det', 'id_planilla', 'id_nom', 'estado'));
        $this->assertEquals([[1, 'S'], [$id, 'N']], $this->filas('hum_nom_cdp_rp', 'nomina', 'estado'));
        $this->assertContains('Estado|Activa → Anulada', $this->detalleAuditado());
        $this->rechaza('ya está anulada', fn () => $this->recorder()->anular($id, $this->auditoria()));
    }

    /** Una incapacidad que se quitó después de pagar dejaba sin planilla lo que ya se le había descontado. */
    public function test_avisa_si_lo_descontado_no_llega_a_la_planilla(): void
    {
        $this->assertSame([], (new PropuestaPlanilla($this->db))->de([1])['avisos']);
        $this->db->table('humnomina_det')->where('id_nom', 1)->where('cedulanit', '20')->where('idfuncionario', '2')->update(['detalle' => 'INCAPACIDADES - SUELDO PERSONAL DE NOMINA']);

        [$aviso] = (new PropuestaPlanilla($this->db))->de([1])['avisos'];

        $this->assertStringContainsString('se le descontaron 240,000 en el pago y aquí quedan 160,000', $aviso);
    }

    public function test_corrige_un_aporte_de_la_entidad_y_lo_audita(): void
    {
        $id = $this->crear();
        $filas = $this->planillas()->filas($id);
        $this->assertFalse($this->recorder()->editar($id, $filas, $this->auditoria()));
        $antes = $filas[0];
        // Lo del empleado viene del pago: aunque llegue escrito, no cambia.
        $filas[0] = ['valor_arl' => '30000', 'valor_salud_empleado' => 1] + $filas[0];

        $this->assertTrue($this->recorder()->editar($id, $filas, $this->auditoria()));

        $ahora = $this->planillas()->filas($id)[0];
        $diferencia = 30_000 - $antes['valor_arl'];
        $this->assertEquals([30_000, $antes['valor_salud_empleado'], $antes['valor_neto'] + $diferencia, $antes['resultado'] + $diferencia], [$ahora['valor_arl'], $ahora['valor_salud_empleado'], $ahora['valor_neto'], $ahora['resultado']]);
        $this->assertStringContainsString('→', implode($this->detalleAuditado()));
    }

    public function test_con_solicitud_o_aprobada_no_se_toca(): void
    {
        $id = $this->crear();
        $this->db->statement("INSERT INTO ccpet_solicitudnomina_cdp_cab (consecutivo, id_nom, estado) VALUES (12, ?, 'S')", [$id]);
        $this->rechaza('solicitud de CDP 12. No se puede anular', fn () => $this->recorder()->anular($id, $this->auditoria()));
        $this->rechaza('No se puede cambiar', fn () => $this->recorder()->editar($id, [], $this->auditoria()));
        $this->db->table('humnomina')->where('id_nom', $id)->update(['estado' => 'P']);
        $this->rechaza('ya está aprobada', fn () => $this->recorder()->anular($id, $this->auditoria()));
        $this->rechaza('no existe', fn () => $this->recorder()->anular(1, $this->auditoria()));
    }

    public function test_no_guarda_si_falta_algo_o_cambio(): void
    {
        $auditados = $this->db->table('auditoria')->count();
        $this->rechaza('fecha', fn (): int => $this->recorder()->crear([1], '2026-06-31', [], $this->auditoria()));
        $this->rechaza('Actualice la página', fn (): int => $this->recorder()->crear([], '2026-06-30', [], $this->auditoria()));
        $this->rechaza('revise los valores', fn (): int => $this->recorder()->crear([1], '2026-06-30', [], $this->auditoria()));
        $this->assertSame([1, $auditados], [$this->db->table('humnomina')->count(), $this->db->table('auditoria')->count()]);
    }

    private function crear(): int
    {
        return $this->recorder()->crear([1], '2026-07-02', (new PropuestaPlanilla($this->db))->de([1])['filas'], $this->auditoria());
    }

    private function recorder(): PlanillaRecorder
    {
        return new PlanillaRecorder($this->db);
    }

    private function planillas(): PlanillaReader
    {
        return new PlanillaReader($this->db);
    }

    /** @return list<array{int, string, bool}> */
    private function disponibles(): array
    {
        return array_map(static fn (array $pago): array => [$pago['id'], $pago['mes'], $pago['sueldo']], $this->planillas()->disponibles());
    }

    /** @return list<string>  los datos de la última auditoría */
    private function detalleAuditado(): array
    {
        return json_decode((string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'), true)['cabecera'];
    }

    /** @return list<list<mixed>> */
    private function filas(string $tabla, string ...$columnas): array
    {
        return array_values($this->db->table($tabla)->orderBy('id')->get($columnas)->map(static fn (object $fila): array => array_values((array) $fila))->all());
    }

    private function rechaza(string $mensaje, callable $accion): void
    {
        try {
            $accion();
            $this->fail('Tenía que rechazarlo.');
        } catch (InvalidLiquidacion $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }
}
