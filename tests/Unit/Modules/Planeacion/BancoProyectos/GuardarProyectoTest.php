<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\InvalidProyecto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GuardarProyectoTest extends TestCase
{
    use BancoDePrueba;

    public function test_crea_el_proyecto_con_el_sector_y_el_subprograma_de_su_programa(): void
    {
        $this->catalogos();

        $id = $this->crear();

        $proyecto = $this->db->table('plan_banco_proyectos')->sole();
        $this->assertSame(['24', '2409', '24090600', 'Vías seguras', 'S', 0, '2026-02-01', '2026-12-23'], [$proyecto->sector, $proyecto->programa, $proyecto->subprograma, $proyecto->objeto, $proyecto->estado, (int) $proyecto->inscrito, $proyecto->fecha_registro, $proyecto->fecha_actualizacion]);
        $recurso = $this->db->table('plan_banco_proyectos_det')->sole();
        $this->assertSame(['24.1 ', 1000.0, 1000.0], [$recurso->meta, (float) $recurso->inicial, (float) $recurso->valor], 'la meta queda como en el plan indicativo');
        $this->assertSame('Pintar', $this->db->table('plan_banco_proyectos_det_actividades')->sole()->descripcion);
        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['crear', (string) $id], [$accion, $consecutivo]);
        $this->assertStringContainsString('2024506830001', $detalle);
        $this->assertStringContainsString('1,000.00', $detalle);
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('datosNoValidos')]
    public function test_rechaza_lo_que_no_existe_y_no_escribe_nada(array $cambios, string $campo): void
    {
        $this->catalogos();

        $this->rechaza(fn () => $this->crear($cambios), InvalidProyecto::class, $campo, 'plan_banco_proyectos');
        $this->assertSame(0, $this->db->table('plan_banco_proyectos_det')->count());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function datosNoValidos(): iterable
    {
        yield 'sin nombre' => [['objeto' => ' '], 'objeto'];
        yield 'BPIN corto' => [['bpin' => '202450683'], 'bpin'];
        yield 'fecha imposible' => [['fecha' => '2026-02-30'], 'fecha'];
        yield 'estado del proyecto inventado' => [['viabilidad' => 'aprobado'], 'viabilidad'];
        yield 'plan que no existe' => [['plan' => 9], 'plan'];
        yield 'programa sin plan indicativo' => [['programa' => '1905'], 'programa'];
        yield 'dependencia de otra sección' => [['seccion' => '18'], 'dependencia'];
        yield 'dependencia de otro año' => [['fecha' => '2025-02-01'], 'dependencia'];
        yield 'área inactiva' => [['responsable' => 2], 'responsable'];
        yield 'sin fuentes' => [['recursos' => []], 'recursos'];
        yield 'meta de otro programa' => [['recursos' => [self::recurso(['meta' => '99'])]], 'recursos'];
        yield 'fuente inventada' => [['recursos' => [self::recurso(['fuente' => '9.9'])]], 'recursos'];
        yield 'año fuera del plan' => [['recursos' => [self::recurso(['vigencia' => '2028'])]], 'recursos'];
        yield 'actividad vacía' => [['actividades' => [['indicador' => '240900100', 'descripcion' => '']]], 'actividades'];
    }

    public function test_no_repite_el_bpin_en_la_misma_dependencia_salvo_que_el_otro_este_anulado(): void
    {
        $this->catalogos();
        $id = $this->crear();
        $this->db->table('auditoria')->delete();

        $this->rechaza(fn () => $this->crear(), InvalidProyecto::class, 'bpin', 'plan_banco_proyectos');

        $this->db->table('plan_banco_proyectos')->update(['estado' => 'N']);
        $this->assertGreaterThan($id, $this->crear());
    }

    public function test_al_editar_conserva_las_filas_que_siguen_y_audita_solo_el_cambio(): void
    {
        $this->catalogos();
        $id = $this->crear(['recursos' => [self::recurso(), self::recurso(['vigencia' => '2027'])]]);
        $fila = $this->db->table('plan_banco_proyectos_det')->orderBy('id')->value('id');
        $this->db->table('auditoria')->delete();

        $this->actualizar($id, ['recursos' => [self::recurso(['adicion' => 500]), self::recurso(['fuente' => '1.2', 'inicial' => 0])]]);

        $recursos = $this->db->table('plan_banco_proyectos_det')->orderBy('id')->get();
        $this->assertSame([['1.1', 1500.0], ['1.2', 0.0]], $recursos->map(static fn (\stdClass $r): array => [$r->fuente, (float) $r->valor])->all());
        $this->assertSame($fila, $recursos[0]->id);
        [$accion, , $detalle] = $this->auditado();
        $this->assertSame('editar', $accion);
        $this->assertStringContainsString('Valor del proyecto|2,000.00 → 1,500.00', $detalle);
        $this->assertStringNotContainsString('Código BPIN', $detalle);
    }

    public function test_lo_que_ya_no_esta_en_los_catalogos_se_conserva_si_no_cambia(): void
    {
        $this->catalogos();
        $id = $this->crear();
        foreach (['plan_indicativo_cab', 'ccpet_fuentes_cuipo', 'pptoseccion_presupuestal', 'planacareas'] as $tabla) {
            $this->db->table($tabla)->delete();
        }

        $this->actualizar($id, ['objeto' => 'Otro nombre']);

        $this->assertSame(['Otro nombre', '24', '24090600'], array_values((array) $this->db->table('plan_banco_proyectos')->first(['objeto', 'sector', 'subprograma'])));
        $this->assertSame(1, $this->db->table('plan_banco_proyectos_det')->count());
        $this->db->table('auditoria')->delete();
        $this->rechaza(fn () => $this->actualizar($id, ['recursos' => [self::recurso(['vigencia' => '2027'])]]), InvalidProyecto::class, 'recursos', 'plan_banco_proyectos_det');
    }

    public function test_no_guarda_encima_de_otro_cambio_ni_en_un_anulado(): void
    {
        $this->catalogos();
        $id = $this->crear();
        $huella = $this->recorder()->huella($id);
        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 1]);
        $this->assertSame($huella, $this->recorder()->huella($id), 'inscribirlo no estorba al que edita');
        $this->db->table('auditoria')->delete();

        $this->db->table('plan_banco_proyectos')->update(['objeto' => 'Lo cambió otro usuario']);
        $this->rechaza(fn () => $this->actualizar($id, [], $huella), InvalidProyecto::class, '', 'plan_banco_proyectos');

        $this->db->table('plan_banco_proyectos')->update(['estado' => 'N']);
        $this->rechaza(fn () => $this->actualizar($id, []), InvalidProyecto::class, '', 'plan_banco_proyectos');
        $this->rechaza(fn () => $this->actualizar(99, [], ''), InvalidProyecto::class, '', 'plan_banco_proyectos');
    }

    public function test_lo_solicitado_no_se_quita_pero_sus_valores_se_corrigen(): void
    {
        $this->catalogos();
        $id = $this->crear(['recursos' => [self::recurso(), self::recurso(['fuente' => '1.2'])]]);
        $solicitud = $this->solicitar($id);
        $this->db->table('auditoria')->delete();

        $this->rechaza(fn () => $this->actualizar($id, ['recursos' => [self::recurso(['fuente' => '1.2'])]]), InvalidProyecto::class, 'recursos', 'plan_banco_proyectos_det');
        $this->rechaza(fn () => $this->actualizar($id, ['recursos' => [self::recurso(), self::recurso(['fuente' => '1.2'])], 'bpin' => '2024506830009']), InvalidProyecto::class, 'bpin', 'plan_banco_proyectos');

        $this->actualizar($id, ['recursos' => [self::recurso(['inicial' => 700])]]);
        $this->assertSame(700.0, (float) $this->db->table('plan_banco_proyectos_det')->sole()->valor);

        $this->db->table('plan_solicitud_proyectos_cab')->where('id', $solicitud)->update(['estado' => 'N']);
        $this->actualizar($id, ['recursos' => [self::recurso(['fuente' => '1.2'])], 'bpin' => '2024506830009']);
        $this->assertSame('1.2', $this->db->table('plan_banco_proyectos_det')->sole()->fuente);
    }
}
