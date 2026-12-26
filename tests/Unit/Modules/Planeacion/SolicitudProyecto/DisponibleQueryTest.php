<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SolicitudProyecto;

use Modules\Planeacion\BancoProyectos\ProyectosInscritosQuery;
use Modules\Planeacion\CertificadoProyecto\InvalidCertificadoProyecto;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\SolicitudProyecto\DisponibleQuery;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

/** El proyecto tiene $1.000 de la fuente 1.1 y $500 de la 1.2, sin certificar. */
final class DisponibleQueryTest extends TestCase
{
    use CicloDeProyecto;

    public function test_suma_y_resta_las_modificaciones_de_planeacion(): void
    {
        $this->proyecto();
        $acto = $this->acto();
        $this->rubro('plan_adiciones', $acto, 300);
        $this->rubro('plan_reducciones', $acto, 50);
        $this->rubro('plan_traslados', $acto, 200, ['tipo' => 'R']);
        $this->rubro('plan_traslados', $acto, 200, ['tipo' => 'C', 'fuente' => '1.2']);

        $this->assertSame([[1050.0, 1000.0, 50.0], [700.0, 500.0, 200.0]], $this->disponibles());
        $this->assertSame(1750.0, (new ProyectosInscritosQuery($this->db))->deVigencia('2026')[0]['disponible']);
    }

    public function test_la_meta_se_reconoce_con_espacio_o_sin_meta(): void
    {
        $this->proyecto();
        $acto = $this->acto('F');
        $this->rubro('plan_adiciones', $acto, 10, ['meta' => '24.1 ']);
        $this->rubro('plan_adiciones', $acto, 5, ['meta' => '']);
        $this->rubro('plan_adiciones', $acto, 99, ['meta' => '24.2']);

        $this->assertSame(1015.0, $this->disponibles()[0][0]);
    }

    public function test_no_cuenta_un_acto_anulado_ni_otra_vigencia_ni_otra_dependencia(): void
    {
        $this->proyecto();
        $this->rubro('plan_adiciones', $this->acto('N'), 300);
        $this->rubro('plan_adiciones', $this->acto(vigencia: '2025'), 300, ['vigencia' => '2025']);
        $this->rubro('plan_adiciones', $this->acto(), 300, ['seccion_presupuestal' => '02']);

        $this->assertSame([1000.0, 500.0], array_column($this->disponibles(), 0));
    }

    public function test_lo_que_presupuesto_ya_tiene_no_se_cuenta_dos_veces(): void
    {
        $this->proyecto();
        $acto = $this->acto();
        $this->rubro('plan_adiciones', $acto, 300);
        $this->rubro('plan_adiciones', $acto, 40, ['fuente' => '1.2']);
        $enPresupuesto = $this->db->table('ccpetacuerdos')->insertGetId(['estado' => 'S', 'plan_acuerdo_id' => $acto]);
        $this->rubro('ccpet_adiciones', $enPresupuesto, 250, ['meta' => '']);

        // El primero vale lo que dice Presupuesto; el segundo aún no ha pasado.
        $this->assertSame([[1250.0, 1250.0, 0.0], [540.0, 500.0, 40.0]], $this->disponibles());

        // Finalizado allá, lo que no se pasó ya no se espera.
        $this->db->table('ccpetacuerdos')->update(['estado' => 'F']);
        $this->assertSame([1250.0, 500.0], array_column($this->disponibles(), 0));
    }

    public function test_un_enlace_anulado_no_cuenta_como_pasado(): void
    {
        $this->proyecto();
        $acto = $this->acto();
        $this->rubro('plan_adiciones', $acto, 300);
        $this->db->table('ccpetacuerdos')->insert(['estado' => 'N', 'plan_acuerdo_id' => $acto]);

        $this->assertSame([1300.0, 1000.0, 300.0], $this->disponibles()[0]);
    }

    public function test_se_puede_solicitar_pero_no_certificar_hasta_que_pase_a_presupuesto(): void
    {
        $this->proyecto();
        $acto = $this->acto();
        $this->rubro('plan_adiciones', $acto, 300);
        $solicitud = $this->solicitar(['1.1' => 1200]);

        try {
            $this->certificar($solicitud);
            $this->fail('Se esperaba un error.');
        } catch (InvalidCertificadoProyecto $error) {
            $this->assertStringContainsString('1.1', $error->getMessage());
        }

        $enPresupuesto = $this->db->table('ccpetacuerdos')->insertGetId(['estado' => 'S', 'plan_acuerdo_id' => $acto]);
        $this->rubro('ccpet_adiciones', $enPresupuesto, 300);
        $this->assertGreaterThan(0, $this->certificar($solicitud));
        $this->assertSame([100.0, 100.0, 0.0], $this->disponibles()[0]);
    }

    /** Presupuesto escribe la meta en "0": las dos metas del indicador gastan lo mismo. */
    public function test_las_metas_que_presupuesto_no_separa_comparten_el_disponible(): void
    {
        $this->proyecto();
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '0']);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.2', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 400]);
        $this->certificar($this->solicitar(['1.1' => 300]));
        $this->cdp(450);
        $this->db->table('ccpetcdp_detalle')->update(['meta' => '']);
        $this->rubro('plan_adiciones', $this->acto(), 100, ['meta' => '24.2']);

        // 1.000 - 450 de CDP + 100, en las dos metas de la 1.1; y una sola vez en el proyecto.
        $this->assertSame([[650.0, 550.0, 100.0], [500.0, 500.0, 0.0], [650.0, 550.0, 100.0]], $this->disponibles());
        $this->assertSame(1150.0, (new ProyectosInscritosQuery($this->db))->deVigencia('2026')[0]['disponible']);
    }

    private function acto(string $estado = 'S', string $vigencia = '2026'): int
    {
        return $this->db->table('plan_acuerdos')->insertGetId(['vigencia' => $vigencia, 'estado' => $estado]);
    }

    /** @param  array<string, string>  $cambios */
    private function rubro(string $tabla, int $acto, float $valor, array $cambios = []): void
    {
        $this->db->table($tabla)->insert([
            'id_acuerdo' => $acto, 'bpim' => self::BPIN, 'seccion_presupuestal' => '01', 'vigencia' => '2026', 'codigo_vigenciag' => '1', 'programatico' => '240900100',
            'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'valor' => $valor, ...$cambios,
        ]);
    }

    /** @return list<array{float, float, float}>  disponible, por certificar y por incorporar de la fuente 1.1 y la 1.2 */
    private function disponibles(): array
    {
        $renglones = (new RenglonesQuery($this->db))->delBanco(1, '2026');

        return array_map(static fn ($disponible): array => array_slice(array_values($disponible->toArray()), 0, 3), array_values((new DisponibleQuery($this->db))->deRenglones($renglones, '2026')));
    }
}
