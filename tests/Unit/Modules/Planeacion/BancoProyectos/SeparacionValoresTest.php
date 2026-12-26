<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\SeparacionValores;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

/**
 * El proyecto de CicloDeProyecto tiene $1.000 de la fuente 1.1 y $500 de la 1.2,
 * los mismos que su presupuesto inicial.
 */
final class SeparacionValoresTest extends TestCase
{
    use CicloDeProyecto {
        setUp as crearTablas;
    }

    protected function setUp(): void
    {
        $this->crearTablas();
        foreach (['plan_adiciones', 'plan_reducciones', 'plan_traslados'] as $tabla) {
            $this->db->statement("ALTER TABLE {$tabla} ADD cuenta VARCHAR(5) NOT NULL DEFAULT ''");
        }
        $this->proyecto();
    }

    private function modificar(string $tabla, float $valor, string $fuente = '1.1', string $tipo = '', int $acto = 0, string $meta = ''): void
    {
        $this->db->table($tabla)->insert(['bpim' => self::BPIN, 'seccion_presupuestal' => '01', 'vigencia' => '2026', 'codigo_vigenciag' => '1', 'programatico' => '240900100', 'meta' => $meta,
            'fuente' => $fuente, 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo' => $tipo, 'tipo_cuenta' => 'G', 'id_acuerdo' => $acto]);
    }

    private function sinMetaEnPresupuesto(): void
    {
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '0']);
    }

    /** @return list<float>  inicial, adición, reducción, crédito, contracrédito y vigente */
    private function partes(int $recurso = 1): array
    {
        $fila = $this->db->table('plan_banco_proyectos_det')->where('id', $recurso)->first();

        return array_map(floatval(...), [$fila->inicial, $fila->adicion, $fila->reduccion, $fila->credito, $fila->contracredito, $fila->valor]);
    }

    public function test_el_que_vale_su_definitivo_toma_las_partes_de_presupuesto(): void
    {
        $this->sinMetaEnPresupuesto();
        $this->modificar('ccpet_adiciones', 300);
        $this->modificar('ccpet_traslados', 50, tipo: 'R');
        $this->db->table('plan_banco_proyectos_det')->where('id', 1)->update(['valor' => 1250]);

        $this->assertSame(['separados' => 2, 'sin_separar' => 0], (new SeparacionValores($this->db))->separar());

        $this->assertSame([1000.0, 300.0, 0.0, 0.0, 50.0, 1250.0], $this->partes());
        $this->assertSame([500.0, 0.0, 0.0, 0.0, 0.0, 500.0], $this->partes(2));
    }

    public function test_el_que_no_cuadra_queda_como_inicial_y_conserva_su_valor(): void
    {
        $this->sinMetaEnPresupuesto();
        $this->modificar('ccpet_adiciones', 300);

        $this->assertSame(['separados' => 1, 'sin_separar' => 1], (new SeparacionValores($this->db))->separar());

        $this->assertSame([1000.0, 0.0, 0.0, 0.0, 0.0, 1000.0], $this->partes());
    }

    public function test_varias_metas_de_una_fuente_se_reparten_segun_su_valor(): void
    {
        $this->sinMetaEnPresupuesto();
        $this->modificar('ccpet_adiciones', 500);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.2', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 500]);

        (new SeparacionValores($this->db))->separar();

        $this->assertSame([666.67, 333.33, 0.0, 0.0, 0.0, 1000.0], $this->partes());
        $this->assertSame([333.33, 166.67, 0.0, 0.0, 0.0, 500.0], $this->partes(3));
    }

    public function test_aplica_lo_de_planeacion_que_el_banco_no_tenia(): void
    {
        $this->db->table('plan_acuerdos')->insert(['consecutivo' => 5, 'numero_acuerdo' => 'X', 'fecha' => '2026-02-01', 'vigencia' => '2026', 'estado' => 'S']);
        $this->db->table('ccpetacuerdos')->insert(['consecutivo' => 9, 'numero_acuerdo' => 'X', 'fecha' => '2026-02-01', 'estado' => 'S', 'plan_acuerdo_id' => 1]);
        $this->modificar('plan_traslados', 100, tipo: 'C', acto: 1, meta: '24.1');
        $this->modificar('ccpet_traslados', 100, tipo: 'C', acto: 1);

        (new SeparacionValores($this->db))->separar();

        $this->assertSame([1000.0, 0.0, 0.0, 100.0, 0.0, 1100.0], $this->partes());
    }

    public function test_lo_de_planeacion_que_ya_se_habia_sumado_a_mano_no_se_repite(): void
    {
        $this->sinMetaEnPresupuesto();
        $this->db->table('plan_acuerdos')->insert(['consecutivo' => 5, 'numero_acuerdo' => 'X', 'fecha' => '2026-02-01', 'vigencia' => '2026', 'estado' => 'S']);
        $this->db->table('ccpetacuerdos')->insert(['consecutivo' => 9, 'numero_acuerdo' => 'X', 'fecha' => '2026-02-01', 'estado' => 'S', 'plan_acuerdo_id' => 1]);
        $this->modificar('plan_traslados', 100, tipo: 'C', acto: 1, meta: '24.1');
        $this->modificar('ccpet_traslados', 100, tipo: 'C', acto: 1);
        $this->db->table('plan_banco_proyectos_det')->where('id', 1)->update(['valor' => 1100]);

        (new SeparacionValores($this->db))->separar();

        $this->assertSame([1000.0, 0.0, 0.0, 100.0, 0.0, 1100.0], $this->partes());
    }
}
