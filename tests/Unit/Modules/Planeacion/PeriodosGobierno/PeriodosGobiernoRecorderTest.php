<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\PeriodosGobierno;

use Modules\Planeacion\PeriodosGobierno\FiltrosPeriodos;
use Modules\Planeacion\PeriodosGobierno\InvalidPeriodoGobierno;
use Modules\Planeacion\PeriodosGobierno\PeriodoGobierno;
use Modules\Planeacion\PeriodosGobierno\PeriodosGobiernoRecorder;
use Modules\Planeacion\PeriodosGobierno\PeriodosGobiernoRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class PeriodosGobiernoRecorderTest extends TestCase
{
    use PlaneacionTables;

    private function periodos(): PeriodosGobiernoRepository
    {
        return new PeriodosGobiernoRepository($this->db);
    }

    private function recorder(): PeriodosGobiernoRecorder
    {
        return new PeriodosGobiernoRecorder($this->db, $this->periodos());
    }

    private function crear(int $inicial): int
    {
        return $this->recorder()->crear(new PeriodoGobierno($inicial, $inicial + 3), self::auditoria(), 'crear');
    }

    private function editar(int $id, int $inicial): bool
    {
        return $this->recorder()->editar($id, new PeriodoGobierno($inicial, $inicial + 3), self::auditoria(), 'editar');
    }

    public function test_crea_el_siguiente_periodo_y_deja_auditoria(): void
    {
        $id = $this->crear(2028);

        $this->assertSame('2028 - 2031', $this->periodos()->encontrar($id)?->etiqueta());
        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['crear', (string) $id], [$accion, $consecutivo]);
        $this->assertStringContainsString('Vigencia inicial|2028', $detalle);
    }

    public function test_los_periodos_activos_no_se_cruzan(): void
    {
        $this->rechaza(fn () => $this->crear(2027), InvalidPeriodoGobierno::class, 'vigencia_inicial', 'para_periodos_gobierno');
        // El inactivo no cuenta.
        $this->assertGreaterThan(0, $this->crear(2020));
    }

    public function test_edita_los_anios_sin_uso_y_la_auditoria_dice_que_cambio(): void
    {
        $this->assertTrue($this->editar(1, 2028));

        [$accion, , $detalle] = $this->auditado();
        $this->assertSame('editar', $accion);
        $this->assertStringContainsString('Vigencia inicial|2024 → 2028', $detalle);
        $this->assertStringNotContainsString('Estado', $detalle);
    }

    public function test_guardar_sin_cambios_no_escribe(): void
    {
        $this->assertFalse($this->editar(1, 2024));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    /** Quirk: la revisión del cruce solo se hace a los activos. */
    public function test_un_periodo_inactivo_se_edita_aunque_se_cruce(): void
    {
        $this->assertTrue($this->editar(2, 2025));
        $this->assertFalse($this->periodos()->encontrar(2)?->activo);
    }

    public function test_los_anios_no_cambian_con_planes_indicativos_aunque_esten_inactivos(): void
    {
        $this->usarPlan('N');

        $this->assertStringContainsString('1 plan(es) indicativo(s)', $this->periodos()->motivoAniosFijos(1));
        $this->rechaza(fn () => $this->editar(1, 2028), InvalidPeriodoGobierno::class, 'vigencia_inicial', 'para_periodos_gobierno');
    }

    public function test_los_anios_no_cambian_con_proyectos(): void
    {
        $this->db->table('plan_banco_proyectos')->insert(['pdt_id' => 1, 'bpin' => '1', 'objeto' => 'X', 'estado_proyecto' => 'S']);

        $this->rechaza(fn () => $this->editar(1, 2028), InvalidPeriodoGobierno::class, 'vigencia_inicial', 'para_periodos_gobierno');
    }

    public function test_no_edita_uno_que_no_existe(): void
    {
        $this->rechaza(fn () => $this->editar(99, 2028), InvalidPeriodoGobierno::class, '', 'para_periodos_gobierno');
    }

    public function test_no_se_inactiva_con_un_plan_de_desarrollo_activo(): void
    {
        $this->rechaza(fn () => $this->recorder()->cambiarEstado(1, false, self::auditoria(), 'estado'), InvalidPeriodoGobierno::class, '', 'para_periodos_gobierno');

        $this->db->table('plan_pdt')->update(['estado' => 'N']);
        $this->recorder()->cambiarEstado(1, false, self::auditoria(), 'estado');

        $this->assertFalse($this->periodos()->encontrar(1)?->activo);
        $this->assertStringContainsString('Estado|Activo → Inactivo', $this->auditado()[2]);
    }

    public function test_se_reactiva_si_no_se_cruza_con_otro(): void
    {
        $this->recorder()->cambiarEstado(2, true, self::auditoria(), 'estado');
        $this->assertTrue($this->periodos()->encontrar(2)?->activo);

        $this->db->table('auditoria')->delete();
        $this->db->table('para_periodos_gobierno')->insert(['vigencia_inicial' => 2023, 'vigencia_final' => 2026, 'estado' => 'N']);
        $this->rechaza(fn () => $this->recorder()->cambiarEstado(3, true, self::auditoria(), 'estado'), InvalidPeriodoGobierno::class, 'vigencia_inicial', 'para_periodos_gobierno');
    }

    public function test_busca_por_id_anio_periodo_y_estado(): void
    {
        $buscar = fn (FiltrosPeriodos $filtros): array => array_column($this->periodos()->buscar($filtros)['filas'], 'id');

        $this->assertSame([1, 2], $buscar(new FiltrosPeriodos()));
        $this->assertSame([2], $buscar(new FiltrosPeriodos(codigo: '2')));
        $this->assertSame([1], $buscar(new FiltrosPeriodos(texto: '2024 - 2027')));
        $this->assertSame([2], $buscar(new FiltrosPeriodos(texto: '2023')));
        $this->assertSame([], $buscar(new FiltrosPeriodos(texto: '%')));
        $this->assertSame([2], $buscar(new FiltrosPeriodos(estado: 'N')));
        $this->assertSame([1, 0], array_column($this->periodos()->buscar(new FiltrosPeriodos())['filas'], 'planes'));
        $pagina = $this->periodos()->buscar(new FiltrosPeriodos(porPagina: 1, pagina: 9));
        $this->assertSame([2, 2, 2, 1], [$pagina['total'], $pagina['paginas'], $pagina['pagina'], count($pagina['filas'])]);
    }

    /** La pantalla anterior saltaba los inactivos. */
    public function test_los_vecinos_incluyen_los_inactivos(): void
    {
        $this->assertSame(['anterior' => 0, 'siguiente' => 2], $this->periodos()->vecinos(1));
        $this->assertSame(['anterior' => 1, 'siguiente' => 0], $this->periodos()->vecinos(2));
    }
}
