<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\PlanIndicativo;

use Modules\Planeacion\PlanIndicativo\InvalidPlanIndicativo;
use Modules\Planeacion\PlanIndicativo\PlanIndicativoRecorder;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class PlanIndicativoRecorderTest extends TestCase
{
    use PlaneacionTables;

    private function inactivar(int $id): void
    {
        (new PlanIndicativoRecorder($this->db))->inactivar($id, self::auditoria(), 'inactivar');
    }

    private function usarMeta(int $planDesarrollo, string $estado): void
    {
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'codigo' => '19.1', 'indicador' => '190500100']);
        $proyecto = $this->db->table('plan_banco_proyectos')->insertGetId(['pdt_id' => $planDesarrollo, 'bpin' => '1', 'objeto' => 'A', 'estado_proyecto' => 'viabilizado', 'estado' => $estado]);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => $proyecto, 'valor' => 5, 'indicador' => '190500100', 'meta' => '19.1']);
    }

    public function test_inactiva_y_deja_auditoria(): void
    {
        $this->usarPlan();

        $this->inactivar(1);

        $this->assertSame('N', $this->db->table('plan_indicativo_cab')->value('estado'));
        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['anular', '1'], [$accion, $consecutivo]);
        $this->assertStringContainsString('Estado|Activo → Inactivo', $detalle);
        $this->assertStringContainsString('Programa|1905', $detalle);
    }

    public function test_no_inactiva_el_que_usan_los_proyectos_activos(): void
    {
        $this->usarPlan();
        $this->usarMeta(1, 'S');

        try {
            $this->inactivar(1);
            $this->fail('Se esperaba un error.');
        } catch (InvalidPlanIndicativo $error) {
            $this->assertStringContainsString('(código 1)', $error->getMessage());
        }
        $this->assertSame('S', $this->db->table('plan_indicativo_cab')->value('estado'));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_no_cuentan_los_anulados_ni_los_de_otro_plan_de_desarrollo(): void
    {
        $this->usarPlan();
        $this->usarMeta(1, 'N');
        $this->usarMeta(2, 'S');

        $this->assertSame('', (new PlanIndicativoRecorder($this->db))->motivoEnUso(1));
    }

    public function test_el_que_ya_esta_inactivo_se_puede_seguir_editando_aunque_este_en_uso(): void
    {
        $this->usarPlan('N');
        $this->usarMeta(1, 'S');

        $this->assertSame('', (new PlanIndicativoRecorder($this->db))->motivoEnUso(1));
        $this->expectExceptionMessage('ya está inactivo');
        $this->inactivar(1);
    }

    public function test_rechaza_uno_que_no_existe(): void
    {
        $this->expectException(InvalidPlanIndicativo::class);
        $this->inactivar(99);
    }
}
