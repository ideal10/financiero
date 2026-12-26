<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\ProyectosInscritosQuery;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

final class ProyectosInscritosQueryTest extends TestCase
{
    use CicloDeProyecto;

    public function test_trae_los_que_tienen_recursos_ese_ano_con_lo_que_se_puede_filtrar(): void
    {
        $this->proyecto();

        $this->assertSame([[
            'id' => 1, 'bpin' => self::BPIN, 'objeto' => 'VÍAS SEGURAS', 'codigo_programa' => '2409', 'programa' => '2409 - Seguridad vial', 'disponible' => 1500.0, 'recursos' => 2,
            'fuentes' => [['code' => '1.1', 'name' => 'Propios'], ['code' => '1.2', 'name' => 'SGP']],
            'indicadores' => [['code' => '240900100', 'name' => 'Vías señalizadas']],
            'metas' => [['code' => '24.1', 'name' => 'Señalizar vías']],
        ]], $this->proyectos());
        $this->assertSame([[], []], [$this->proyectos('2027'), $this->proyectos('')]);
    }

    public function test_el_disponible_es_lo_que_queda_por_certificar_sin_restar_lo_que_se_paso(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar(['1.1' => 600]));
        $this->assertSame(900.0, $this->proyectos()[0]['disponible']);

        // La fuente 1.2 queda con menos que cero: no le quita a la 1.1.
        $this->db->table('ccpproyectospresupuesto_presupuesto')->where('id_fuente', '1.2')->update(['valorcsf' => -50]);
        $this->assertSame(400.0, $this->proyectos()[0]['disponible']);
    }

    public function test_los_que_tienen_disponible_salen_primero(): void
    {
        $this->proyecto();
        $this->db->table('plan_banco_proyectos')->insert(['pdt_id' => 1, 'bpin' => '9', 'objeto' => 'SIN PRESUPUESTO', 'estado_proyecto' => 'viabilizado', 'sector' => '24', 'programa' => '2409', 'dependencia' => '01']);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 2, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 10]);

        $this->assertSame([1 => 1500.0, 2 => 0.0], array_column($this->proyectos(), 'disponible', 'id'));
    }

    public function test_deja_por_fuera_los_inactivos_y_los_que_no_estan_inscritos(): void
    {
        $this->proyecto();
        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 0]);
        $this->assertSame([], $this->proyectos());

        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 1, 'estado' => 'N']);
        $this->assertSame([], $this->proyectos());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function proyectos(string $vigencia = '2026'): array
    {
        return (new ProyectosInscritosQuery($this->db))->deVigencia($vigencia);
    }
}
