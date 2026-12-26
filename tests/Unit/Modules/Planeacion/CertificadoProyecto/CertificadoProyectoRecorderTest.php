<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\CertificadoProyecto;

use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoRepository;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoSearch;
use Modules\Planeacion\CertificadoProyecto\Cupo;
use Modules\Planeacion\CertificadoProyecto\InvalidCertificadoProyecto;
use Modules\Planeacion\CertificadoProyecto\NuevoCertificado;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

final class CertificadoProyectoRecorderTest extends TestCase
{
    use CicloDeProyecto;

    private function repository(): CertificadoProyectoRepository
    {
        return new CertificadoProyectoRepository($this->db);
    }

    /** @return list<array<string, mixed>> */
    private function pendientes(string $texto = ''): array
    {
        return $this->repository()->solicitudesPendientes($texto, 1, 25, '2026-12-23')['rows'];
    }

    /** Se rechaza por ese campo y no deja certificado. */
    private function noCertifica(callable $accion, string $campo, string $mensaje = ''): void
    {
        $antes = $this->db->table('contrasolicitudproyecto')->get()->all();
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (InvalidCertificadoProyecto $error) {
            $this->assertSame($campo, $error->campo, $error->getMessage());
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
        $this->assertEquals($antes, $this->db->table('contrasolicitudproyecto')->get()->all());
    }

    public function test_no_se_anula_si_de_el_salio_una_solicitud_de_cdp(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar());
        $this->db->table('plan_solicitud_cdp')->insert(['vigencia' => '2026', 'consecutivo' => 38, 'estado' => 'S']);
        $this->db->table('plan_solicitud_cdp_det')->insert(['id_solicitud_cdp' => 1, 'certificado_id' => 1]);

        $this->noCertifica(fn () => $this->certificados()->anular(1, '2026', self::auditoria(), 'prueba'), '', 'salió la solicitud de CDP 38. Anúlela primero');

        $this->db->table('plan_solicitud_cdp')->update(['estado' => 'N']);
        $this->certificados()->anular(1, '2026', self::auditoria(), 'prueba');
        $this->assertSame('N', $this->db->table('contrasolicitudproyecto')->value('estado'));
    }

    public function test_expide_con_su_consecutivo_y_deja_la_solicitud_certificada(): void
    {
        $this->proyecto();
        $this->db->table('contrasolicitudproyecto')->insert(['consecutivo' => 40, 'vigencia' => '2025', 'estado' => 'CE', 'solicitud_id' => 99]);
        $id = $this->solicitar();

        $this->assertSame(1, $this->certificar($id));

        $this->assertSame('A', $this->estadoSolicitud($id));
        $documento = $this->repository()->documento(1, '2026');
        $impreso = CertificadoProyecto::fromRow($documento);
        $this->assertSame(['1', '2026', 700.0], [$impreso->numero, $impreso->vigencia, $impreso->total]);
        $this->assertSame('10', $impreso->componentes[0]->indicadores[0]['metas'][0]['certificada']);
        $auditoria = $this->ultimaAuditoria();
        $this->assertSame(['crear', '1'], [$auditoria->accion, $auditoria->consecutivo]);
        $this->assertStringContainsString(self::BPIN.'|240900100|24.1|10', $auditoria->detalle);
    }

    public function test_no_certifica_dos_veces_ni_una_anulada_vencida_o_de_otro_ano(): void
    {
        $this->proyecto();
        $primera = $this->solicitar(['1.1' => 100]);
        $this->certificar($primera);
        $anulada = $this->solicitar(['1.1' => 100]);
        $this->solicitudes()->anular($anulada, self::auditoria(), 'p');
        $vencida = $this->solicitar(['1.1' => 100]);
        $this->db->table('plan_solicitud_proyectos_cab')->where('id', $vencida)->update(['fecha_vencimiento' => '2026-12-22']);
        $pendiente = $this->solicitar(['1.1' => 100]);

        $this->noCertifica(fn () => $this->certificar($primera), 'solicitud', 'certificado 1 de 2026');
        $this->noCertifica(fn () => $this->certificar($anulada), 'solicitud');
        $this->noCertifica(fn () => $this->certificar($vencida), 'solicitud', 'venció el 22/12/2026');
        $this->noCertifica(fn () => $this->certificar($pendiente, '2026-11-30'), 'fecha');
        $this->noCertifica(fn () => $this->certificar($pendiente, '2027-01-05'), 'fecha', 'mismo año');
        $this->noCertifica(fn () => $this->certificar(77), 'solicitud');
    }

    public function test_no_certifica_mas_que_el_presupuesto_que_queda(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar(['1.1' => 700]));
        $segunda = $this->solicitar(['1.1' => 400, '1.2' => 100]);

        $this->noCertifica(fn () => $this->certificar($segunda), 'cupo', 'se piden $400.00 y quedan $300.00');

        $rubro = ['bpim' => self::BPIN, 'seccion_presupuestal' => '01', 'vigencia' => '2026', 'codigo_vigenciag' => '1', 'programatico' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF'];
        $this->db->table('ccpet_adiciones')->insert(['valor' => 150] + $rubro);
        $this->db->table('ccpet_reducciones')->insert(['valor' => 20] + $rubro);
        $this->db->table('ccpet_traslados')->insert(['valor' => 10, 'tipo' => 'C'] + $rubro);
        $this->db->table('ccpet_traslados')->insert(['valor' => 40, 'tipo' => 'R'] + $rubro);
        $this->assertSame(400.0, $this->repository()->porCertificar($segunda)['detalle'][0]['indicadores_seleccionados'][0]['metas_seleccionadas'][0]['fuentes_seleccionadas'][0]['disponible']);
        $this->assertSame(2, $this->certificar($segunda));
    }

    public function test_dos_registros_del_mismo_bpin_gastan_el_mismo_rubro(): void
    {
        $this->proyecto();
        foreach (['plan_banco_proyectos' => [], 'plan_banco_proyectos_det' => ['banco_proyecto_id' => 2]] as $tabla => $cambios) {
            $fila = (array) $this->db->table($tabla)->where('id', 1)->first();
            unset($fila['id']);
            $this->db->table($tabla)->insert([...$fila, ...$cambios]);
        }
        $recurso = ['indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'valor' => '600'];
        $id = $this->solicitudes()->crear(self::nueva(cambios: [
            'renglones' => [['proyecto' => 1] + $recurso, ['proyecto' => 2] + $recurso],
            'actividades' => [['proyecto' => 1, 'indicador' => '240900100', 'descripcion' => 'A'], ['proyecto' => 2, 'indicador' => '240900100', 'descripcion' => 'B']],
        ]), self::auditoria(), 'p');

        $this->noCertifica(fn () => $this->certificar($id), 'cupo', 'se piden $1,200.00');
    }

    public function test_dos_metas_presupuestadas_juntas_gastan_el_mismo_rubro(): void
    {
        $this->proyecto();
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '0']);
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'indicador' => '240900100', 'codigo' => '24.2', 'nombre' => 'Otra', 'cuatrenio' => '[{"periodo":"2026","cantidad":"30"}]']);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.2', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 1000]);
        $recurso = ['proyecto' => 1, 'indicador' => '240900100', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'valor' => '600'];
        $id = $this->solicitudes()->crear(self::nueva(cambios: ['renglones' => [['meta' => '24.1'] + $recurso, ['meta' => '24.2'] + $recurso]]), self::auditoria(), 'p');

        $this->noCertifica(fn () => $this->certificar($id), 'cupo', 'se piden $1,200.00 y quedan $1,000.00');
        // La pantalla avisa lo mismo antes de expedir, aunque cada meta por separado sí quepa.
        foreach ($this->repository()->porCertificar($id)['detalle'][0]['indicadores_seleccionados'][0]['metas_seleccionadas'] as $meta) {
            $fuente = $meta['fuentes_seleccionadas'][0];
            $this->assertSame([1000.0, -200.0, false], [$fuente['disponible'], $fuente['quedaria'], $fuente['alcanza']]);
        }
        $this->assertSame([false], array_column($this->pendientes(), 'covered'));
    }

    public function test_las_pendientes_van_por_vencimiento_y_dicen_si_les_alcanza(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar(['1.1' => 700]));
        $sobrepasada = $this->solicitar(['1.1' => 400]);
        $cabe = $this->solicitar(['1.1' => 300]);
        $sinRecursos = $this->solicitar(['1.2' => 100]);
        $this->db->table('plan_solicitud_proyectos_det')->where('solicitud_id', $sinRecursos)->delete();
        $vencida = $this->solicitar(['1.2' => 100]);
        foreach ([$cabe => '2026-12-28', $vencida => '2026-12-22'] as $id => $vencimiento) {
            $this->db->table('plan_solicitud_proyectos_cab')->where('id', $id)->update(['fecha_vencimiento' => $vencimiento]);
        }

        $this->assertSame([$cabe => true, $sobrepasada => false, $sinRecursos => false], array_column($this->pendientes(), 'covered', 'number'));
        $this->assertSame([], $this->pendientes('no existe'));
    }

    public function test_el_cupo_resta_el_mayor_entre_lo_certificado_y_los_cdp(): void
    {
        $this->assertSame(300.0, (new Cupo(1000, 700, 500))->disponible());
        $this->assertSame(200.0, (new Cupo(1000, 700, 800))->disponible());
        $this->assertTrue((new Cupo(1000, 700, 500))->permiteQuitar(200));
        $this->assertFalse((new Cupo(1000, 700, 500))->permiteQuitar(201));
    }

    public function test_la_cantidad_se_exige_y_no_pasa_de_la_programada(): void
    {
        $this->proyecto();
        $id = $this->solicitar();

        $this->noCertifica(fn () => $this->certificar($id, cantidad: 0), 'cantidades');
        $this->noCertifica(fn () => $this->certificar($id, cantidad: 31), 'cantidades', 'supera la programada (30)');
        // La tolerancia de la pantalla anterior.
        $this->assertSame(1, $this->certificar($id, cantidad: 30.99));
    }

    public function test_propone_la_cantidad_sobre_lo_asignado_en_todos_los_anos(): void
    {
        $this->proyecto();
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2027', 'valor' => 600]);

        $meta = $this->repository()->porCertificar($this->solicitar())['detalle'][0]['indicadores_seleccionados'][0]['metas_seleccionadas'][0];

        // 700 de 2100, y no de los 1500 de 2026, por 30 programadas.
        $this->assertSame([10.0, self::META], [$meta['cantidad'], $meta['llave']]);
    }

    public function test_solo_se_editan_la_fecha_y_el_objeto(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar());
        $largo = str_repeat('ñ', 300);

        $this->certificados()->actualizar(1, '2026', '2026-12-15', $largo, self::auditoria(), 'p');

        $fila = $this->db->table('contrasolicitudproyecto')->first();
        $this->assertSame(['2026-12-15', $largo, 200, 700.0], [$fila->fecha, $fila->observaciones, mb_strlen($fila->descripcion), (float) $fila->val_actividad]);
        $this->assertStringContainsString('Fecha|2026-12-10 → 2026-12-15', $this->ultimaAuditoria()->detalle);
        $this->noCertifica(fn () => $this->certificados()->actualizar(1, '2026', '2027-01-15', 'X', self::auditoria(), 'p'), 'fecha');
        $this->noCertifica(fn () => $this->certificados()->actualizar(1, '2026', '2026-11-15', 'X', self::auditoria(), 'p'), 'fecha');
        $this->noCertifica(fn () => $this->certificados()->actualizar(1, '2026', '2026-12-15', '', self::auditoria(), 'p'), 'objeto');
        $this->noCertifica(fn () => $this->certificados()->actualizar(1, '2025', '2025-12-15', 'X', self::auditoria(), 'p'), '');
    }

    public function test_uno_con_fecha_anterior_a_su_solicitud_puede_cambiar_el_objeto(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar());
        $this->db->table('contrasolicitudproyecto')->update(['fecha' => '2026-11-01']);

        $this->certificados()->actualizar(1, '2026', '2026-11-01', 'Otro', self::auditoria(), 'p');

        $this->assertSame('Otro', $this->db->table('contrasolicitudproyecto')->value('observaciones'));
    }

    public function test_anular_devuelve_la_solicitud_y_no_revive_al_guardarlo(): void
    {
        $this->proyecto();
        $id = $this->solicitar();
        $this->certificar($id);

        $this->certificados()->anular(1, '2026', self::auditoria(), 'p');

        $this->assertSame('S', $this->estadoSolicitud($id));
        $this->assertStringContainsString('Estado|Vigente → Anulado', $this->ultimaAuditoria()->detalle);
        $this->noCertifica(fn () => $this->certificados()->actualizar(1, '2026', '2026-12-10', 'X', self::auditoria(), 'p'), '', 'anulado');
        $this->assertSame(2, $this->certificar($id));
    }

    public function test_no_se_anula_si_lo_que_queda_no_respalda_los_cdp(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar(['1.1' => 600]));
        $this->certificar($this->solicitar(['1.1' => 300]));
        $this->cdp(500);

        $this->noCertifica(fn () => $this->certificados()->anular(1, '2026', self::auditoria(), 'p'), '', 'CDP por $500.00');
        $this->certificados()->anular(2, '2026', self::auditoria(), 'p');
        $this->cdp(500, '401');
        $this->certificados()->anular(1, '2026', self::auditoria(), 'p');

        $this->assertSame(['N', 'N'], $this->db->table('contrasolicitudproyecto')->pluck('estado')->all());
    }

    public function test_busca_por_numero_solicitud_y_estado(): void
    {
        $this->proyecto();
        $this->certificar($this->solicitar(['1.1' => 100]));
        $this->certificar($this->solicitar(['1.1' => 200]));
        $this->certificados()->anular(1, '2026', self::auditoria(), 'p');
        $numeros = fn (array $filtros): array => array_column($this->repository()->search(CertificadoProyectoSearch::fromInput($filtros))['rows'], 'number');

        $this->assertSame([2, 1], $numeros([]));
        $this->assertSame([1], $numeros(['estado' => 'N']));
        $this->assertSame([2], $numeros(['solicitud' => '2', 'fecha_inicial' => '2030-01-01']));
        $this->assertSame([1], $numeros(['numero' => '1', 'estado' => 'CE']));
        $this->assertSame([2], $numeros(['valor' => '200', 'texto' => self::BPIN]));
        $this->assertSame(['count' => 1, 'amount' => 200.0], $this->repository()->statusTotals(CertificadoProyectoSearch::fromInput([]))['CE']);
        $this->assertSame([1], array_column($this->pendientes(), 'number'));
    }

    public function test_el_objeto_cabe_en_la_tabla(): void
    {
        $this->expectException(InvalidCertificadoProyecto::class);
        new NuevoCertificado(1, '2026-12-10', str_repeat('a', 901));
    }
}
