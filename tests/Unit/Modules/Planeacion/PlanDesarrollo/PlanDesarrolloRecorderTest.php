<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\PlanDesarrollo;

use Modules\Planeacion\PlanDesarrollo\FiltrosPlanes;
use Modules\Planeacion\PlanDesarrollo\InvalidPlanDesarrollo;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrollo;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrolloRecorder;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrolloRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class PlanDesarrolloRecorderTest extends TestCase
{
    use PlaneacionTables;

    private function planes(): PlanDesarrolloRepository
    {
        return new PlanDesarrolloRepository($this->db);
    }

    private function recorder(): PlanDesarrolloRecorder
    {
        return new PlanDesarrolloRecorder($this->db, $this->planes());
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function crear(array $cambios): int
    {
        return $this->recorder()->crear(PlanDesarrollo::fromInput(PlanDesarrolloTest::envio($cambios)), self::auditoria(), 'crear');
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function editar(int $id, array $cambios): bool
    {
        return $this->recorder()->editar($id, PlanDesarrollo::fromInput(PlanDesarrolloTest::envio($cambios)), self::auditoria(), 'editar');
    }

    /**
     * @param  callable(): mixed  $accion
     */
    private function rechazaPlan(callable $accion, string $campo): void
    {
        $this->rechaza($accion, InvalidPlanDesarrollo::class, $campo, 'plan_pdt');
    }

    private function otroPeriodo(): void
    {
        $this->db->table('para_periodos_gobierno')->insert(['vigencia_inicial' => 2028, 'vigencia_final' => 2031, 'estado' => 'S']);
    }

    public function test_crea_y_la_auditoria_lista_los_objetivos(): void
    {
        $this->otroPeriodo();
        $id = $this->crear(['nombre' => 'Plan dos', 'periodo' => 3, 'fecha_inicio' => '2028-01-01', 'fecha_final' => '2031-12-31']);

        $this->assertSame('PLAN DOS', $this->planes()->encontrar($id)?->nombre);
        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['crear', (string) $id], [$accion, $consecutivo]);
        $this->assertStringContainsString('Periodo de gobierno|2028 - 2031', $detalle);
        $this->assertStringContainsString('"Salud"', $detalle);
    }

    public function test_hay_un_solo_plan_activo_por_periodo(): void
    {
        $this->rechazaPlan(fn () => $this->crear([]), 'periodo');
    }

    public function test_el_periodo_debe_estar_activo_y_las_fechas_dentro(): void
    {
        $this->rechazaPlan(fn () => $this->crear(['periodo' => 2, 'fecha_inicio' => '2020-01-01', 'fecha_final' => '2023-12-31']), 'periodo');
        $this->rechazaPlan(fn () => $this->editar(1, ['fecha_inicio' => '2023-12-31']), 'fecha_inicio');
        $this->rechazaPlan(fn () => $this->editar(1, ['fecha_final' => '2028-01-01']), 'fecha_final');
    }

    public function test_edita_y_la_auditoria_dice_solo_lo_que_cambio(): void
    {
        $this->assertTrue($this->editar(1, ['mandatario' => 'Luis Paz', 'objetivos' => ['Salud', 'Agua, y saneamiento']]));

        $this->assertSame(['Salud', 'Agua, y saneamiento'], $this->planes()->encontrar(1)?->objetivos);
        [$accion, , $detalle] = $this->auditado();
        $this->assertSame('editar', $accion);
        $this->assertStringContainsString('Mandatario|Ana Ruiz → Luis Paz', $detalle);
        $this->assertStringContainsString('Eliminada|Vías', $detalle);
        $this->assertStringContainsString('Agregada|Agua, y saneamiento', $detalle);
        $this->assertStringNotContainsString('Visión', $detalle);
    }

    public function test_guardar_sin_cambios_no_escribe(): void
    {
        $this->assertFalse($this->editar(1, []));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_el_periodo_cambia_mientras_no_haya_nada_programado(): void
    {
        $this->otroPeriodo();
        $cambio = ['periodo' => 3, 'fecha_inicio' => '2028-01-01', 'fecha_final' => '2031-12-31'];
        $this->usarPlan('N');
        $this->rechazaPlan(fn () => $this->editar(1, $cambio), 'periodo');

        $this->db->table('plan_indicativo_cab')->delete();
        $this->assertTrue($this->editar(1, $cambio));
        $this->assertStringContainsString('Periodo de gobierno|2024 - 2027 → 2028 - 2031', $this->auditado()[2]);
    }

    public function test_en_uso_se_edita_todo_menos_el_periodo(): void
    {
        $this->usarPlan();

        $this->assertStringContainsString('1 plan(es) indicativo(s)', $this->planes()->motivoPeriodoFijo(1));
        $this->assertTrue($this->editar(1, ['nombre' => 'Otro']));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function usos(): iterable
    {
        yield 'línea(s) estratégica(s)' => ['plan_eje_estrategico', ['nombre' => 'X', 'descripcion' => 'X', 'prioridad' => 1, 'color_representativo' => '#000000', 'estado' => 'S']];
        yield 'plan(es) indicativo(s)' => ['plan_indicativo_cab', ['sector' => '19', 'programa' => '1905', 'estado' => 'S']];
        yield 'proyecto(s) en banco' => ['plan_banco_proyectos', ['bpin' => '1', 'objeto' => 'X', 'estado_proyecto' => 'S', 'estado' => 'S']];
    }

    /**
     * @param  array<string, mixed>  $fila
     */
    #[DataProvider('usos')]
    public function test_no_se_inactiva_con_algo_activo(string $tabla, array $fila): void
    {
        $this->db->table('plan_eje_estrategico')->delete();
        $this->db->table($tabla)->insert(['pdt_id' => 1] + $fila);

        $this->assertSame(['1 '.$this->dataName()], $this->planes()->usosActivos(1));
        $this->rechazaPlan(fn () => $this->recorder()->inactivar(1, self::auditoria(), 'inactivar'), '');

        $this->db->table($tabla)->update(['estado' => 'N']);
        $this->recorder()->inactivar(1, self::auditoria(), 'inactivar');
        $this->assertFalse($this->planes()->encontrar(1)?->activo);
        [$accion, , $detalle] = $this->auditado();
        $this->assertSame('eliminar', $accion);
        $this->assertStringContainsString('Estado|Activo → Inactivo', $detalle);
    }

    public function test_se_reactiva_con_las_reglas_de_crear(): void
    {
        $this->db->table('plan_pdt')->update(['estado' => 'N']);
        $this->recorder()->reactivar(1, self::auditoria(), 'reactivar');
        $this->assertTrue($this->planes()->encontrar(1)?->activo);
        $this->assertStringContainsString('Estado|Inactivo → Activo', $this->auditado()[2]);

        // Con otro activo en el periodo, o con el periodo inactivo, no.
        $this->db->table('auditoria')->delete();
        $fila = (array) $this->db->table('plan_pdt')->first();
        $this->db->table('plan_pdt')->insert(['id' => 2, 'estado' => 'N'] + $fila);
        $this->rechazaPlan(fn () => $this->recorder()->reactivar(2, self::auditoria(), 'reactivar'), 'periodo');
        $this->db->table('plan_pdt')->where('id', 1)->delete();
        $this->db->table('para_periodos_gobierno')->update(['estado' => 'N']);
        $this->rechazaPlan(fn () => $this->recorder()->reactivar(2, self::auditoria(), 'reactivar'), 'periodo');
    }

    public function test_el_resumen_cuenta_lo_activo_del_plan(): void
    {
        $this->db->table('ccpetsectores')->insert([['codigo' => '19', 'nombre' => 'Salud'], ['codigo' => '19', 'nombre' => 'Salud']]);
        $this->db->table('ccpetprogramas')->insert(['codigo' => '1905', 'nombre' => 'Salud pública']);
        $this->usarPlan();
        $this->usarPlan('N');
        $this->db->table('plan_indicativo_det_indicadores')->insert([['plan_id' => 1], ['plan_id' => 2]]);
        $this->db->table('plan_indicativo_det_metas')->insert([['plan_id' => 1], ['plan_id' => 1]]);
        $this->db->table('plan_banco_proyectos')->insert([
            ['pdt_id' => 1, 'bpin' => '10', 'objeto' => 'Acueducto', 'estado_proyecto' => 'Viable', 'inscrito' => 1],
            ['pdt_id' => 1, 'bpin' => '11', 'objeto' => 'Vía', 'estado_proyecto' => 'Viable', 'inscrito' => 0],
        ]);
        $this->db->table('plan_banco_proyectos_det')->insert([['banco_proyecto_id' => 1, 'valor' => 100.5], ['banco_proyecto_id' => 1, 'valor' => 50], ['banco_proyecto_id' => 2, 'valor' => 10]]);

        $resumen = $this->planes()->resumen(1);

        $this->assertSame(['lineas' => 2, 'planes_indicativos' => 1, 'indicadores' => 1, 'metas' => 2, 'proyectos' => 2, 'inscritos' => 1, 'valor' => 160.5], $resumen['totales']);
        $this->assertSame(['AMBIENTE', 'SOCIAL'], array_column($resumen['lineas'], 'nombre'));
        $this->assertSame([0, 1], array_column($resumen['lineas'], 'planes_indicativos'));
        $this->assertSame('#00aa33', $resumen['lineas'][0]['color']);
        $this->assertSame('19 - Salud', $resumen['planes_indicativos'][0]['sector']);
    }

    public function test_busca_y_ofrece_los_periodos_activos_y_el_propio(): void
    {
        $buscar = fn (FiltrosPlanes $filtros): array => array_column($this->planes()->buscar($filtros)['filas'], 'id');

        $this->assertSame([1], $buscar(new FiltrosPlanes(texto: 'ruiz')));
        $this->assertSame([1], $buscar(new FiltrosPlanes(texto: '2024 - 2027', estado: 'S')));
        $this->assertSame([], $buscar(new FiltrosPlanes(estado: 'N')));
        $this->assertSame([], $buscar(new FiltrosPlanes(codigo: '9')));
        $this->assertSame([1], array_column($this->planes()->periodos(), 'id'));
        $this->assertSame([1, 2], array_column($this->planes()->periodos(2), 'id'));
    }
}
