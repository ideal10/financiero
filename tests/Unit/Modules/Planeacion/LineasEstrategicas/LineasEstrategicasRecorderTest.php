<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\LineasEstrategicas;

use Modules\Planeacion\LineasEstrategicas\FiltrosLineas;
use Modules\Planeacion\LineasEstrategicas\InvalidLineaEstrategica;
use Modules\Planeacion\LineasEstrategicas\LineaEstrategica;
use Modules\Planeacion\LineasEstrategicas\LineasEstrategicasRecorder;
use Modules\Planeacion\LineasEstrategicas\LineasEstrategicasRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class LineasEstrategicasRecorderTest extends TestCase
{
    use PlaneacionTables;

    private function lineas(): LineasEstrategicasRepository
    {
        return new LineasEstrategicasRepository($this->db);
    }

    private function recorder(): LineasEstrategicasRecorder
    {
        return new LineasEstrategicasRecorder($this->db, $this->lineas());
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function crear(array $cambios): int
    {
        return $this->recorder()->crear(LineaEstrategica::fromInput(LineaEstrategicaTest::envio($cambios)), self::auditoria(), 'crear');
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function editar(int $id, array $cambios): bool
    {
        return $this->recorder()->editar($id, LineaEstrategica::fromInput(LineaEstrategicaTest::envio($cambios)), self::auditoria(), 'editar');
    }

    /**
     * @param  callable(): mixed  $accion
     */
    private function rechazaLinea(callable $accion, string $campo): void
    {
        $this->rechaza($accion, InvalidLineaEstrategica::class, $campo, 'plan_eje_estrategico');
    }

    private function otroPlan(): void
    {
        $this->db->table('plan_pdt')->insert(['id' => 2, 'nombre_pdt' => 'PLAN DOS'] + (array) $this->db->table('plan_pdt')->first());
    }

    public function test_crea_y_deja_auditoria(): void
    {
        $id = $this->crear(['nombre' => 'Economía']);

        $this->assertSame('ECONOMÍA', $this->lineas()->encontrar($id)?->nombre);
        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['crear', (string) $id], [$accion, $consecutivo]);
        $this->assertStringContainsString('Prioridad|2 - Alta', $detalle);
        $this->assertStringContainsString('Plan de desarrollo|PLAN UNO', $detalle);
        $this->assertStringContainsString('#255290', $detalle);
    }

    public function test_el_nombre_no_se_repite_entre_las_activas_del_plan(): void
    {
        $this->rechazaLinea(fn () => $this->crear(['nombre' => 'ambiente']), 'nombre');
        $this->rechazaLinea(fn () => $this->editar(1, ['nombre' => 'ambiente']), 'nombre');

        $this->db->table('plan_eje_estrategico')->where('id', 2)->update(['estado' => 'N']);
        $this->assertGreaterThan(0, $this->crear(['nombre' => 'ambiente']));
    }

    public function test_el_plan_debe_estar_activo(): void
    {
        $this->rechazaLinea(fn () => $this->crear(['plan' => 9, 'nombre' => 'X']), 'plan');
        $this->db->table('plan_pdt')->update(['estado' => 'N']);
        $this->rechazaLinea(fn () => $this->crear(['nombre' => 'X']), 'plan');
    }

    public function test_edita_dos_veces_y_conserva_el_color(): void
    {
        $this->assertTrue($this->editar(1, ['color' => '#112233', 'descripcion' => 'LO SOCIAL']));
        $this->assertFalse($this->editar(1, ['color' => '#112233', 'descripcion' => 'LO SOCIAL']));

        $this->assertSame('#112233', $this->db->table('plan_eje_estrategico')->where('id', 1)->value('color_representativo'));
        [, , $detalle] = $this->auditado();
        $this->assertStringContainsString('Color|#255290 → #112233', $detalle);
        $this->assertStringNotContainsString('Prioridad', $detalle);
    }

    public function test_no_pasa_a_otro_plan_si_ya_esta_en_un_plan_indicativo(): void
    {
        $this->otroPlan();
        $this->usarPlan('N');

        $this->assertStringContainsString('1 plan(es) indicativo(s)', $this->lineas()->motivoPlanFijo(1));
        $this->assertSame('', $this->lineas()->motivoPlanFijo(2));
        $this->rechazaLinea(fn () => $this->editar(1, ['plan' => 2]), 'plan');
        $this->assertTrue($this->editar(1, ['nombre' => 'Otra']));
        $this->assertTrue($this->editar(2, ['plan' => 2]));
    }

    public function test_no_se_inactiva_en_un_plan_indicativo_activo(): void
    {
        $this->usarPlan();
        $this->rechazaLinea(fn () => $this->recorder()->inactivar(1, self::auditoria(), 'inactivar'), '');

        $this->db->table('plan_indicativo_cab')->update(['estado' => 'N']);
        $this->recorder()->inactivar(1, self::auditoria(), 'inactivar');
        $this->assertFalse($this->lineas()->encontrar(1)?->activa);
        [$accion, , $detalle] = $this->auditado();
        $this->assertSame('eliminar', $accion);
        $this->assertStringContainsString('Estado|Activa → Inactiva', $detalle);
    }

    public function test_se_reactiva_con_las_reglas_de_crear(): void
    {
        $this->db->table('plan_eje_estrategico')->where('id', 1)->update(['estado' => 'N']);
        $this->recorder()->reactivar(1, self::auditoria(), 'reactivar');
        $this->assertTrue($this->lineas()->encontrar(1)?->activa);
        $this->assertStringContainsString('Estado|Inactiva → Activa', $this->auditado()[2]);

        $this->db->table('auditoria')->delete();
        $this->db->table('plan_eje_estrategico')->insert(['pdt_id' => 1, 'nombre' => 'SOCIAL', 'descripcion' => 'X', 'prioridad' => 1, 'color_representativo' => '#000000', 'estado' => 'N']);
        $this->rechazaLinea(fn () => $this->recorder()->reactivar(3, self::auditoria(), 'reactivar'), 'nombre');
        $this->rechazaLinea(fn () => $this->recorder()->reactivar(1, self::auditoria(), 'reactivar'), '');
    }

    public function test_dice_en_que_planes_indicativos_esta(): void
    {
        $this->db->table('ccpetsectores')->insert(['codigo' => '19', 'nombre' => 'Salud']);
        $this->db->table('ccpetprogramas')->insert(['codigo' => '1905', 'nombre' => 'Salud pública']);
        $this->usarPlan();

        $this->assertSame([['id' => 1, 'sector' => '19 - Salud', 'programa' => '1905 - Salud pública', 'estado' => 'S']], $this->lineas()->planesIndicativos(1));
        $this->assertSame([], $this->lineas()->planesIndicativos(2));
    }

    public function test_busca_en_el_orden_de_prioridad(): void
    {
        $buscar = fn (FiltrosLineas $filtros): array => array_column($this->lineas()->buscar($filtros)['filas'], 'id');

        $this->assertSame([2, 1], $buscar(new FiltrosLineas()));
        $this->assertSame([1], $buscar(new FiltrosLineas(texto: 'lo social')));
        $this->assertSame([2, 1], $buscar(new FiltrosLineas(texto: 'plan uno', planId: 1)));
        $this->assertSame([], $buscar(new FiltrosLineas(planId: 2)));
        $this->assertSame([], $buscar(new FiltrosLineas(estado: 'N')));
        $this->assertSame('#00aa33', $this->lineas()->buscar(new FiltrosLineas(codigo: '2'))['filas'][0]['color']);
        $this->assertSame([['id' => 1, 'nombre' => 'PLAN UNO (2024 - 2027)']], $this->lineas()->planes());
    }
}
