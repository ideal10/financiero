<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SolicitudProyecto;

use Modules\Planeacion\SolicitudProyecto\InvalidSolicitudProyecto;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyecto;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoRepository;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoSearch;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

final class SolicitudProyectoRecorderTest extends TestCase
{
    use CicloDeProyecto;

    private function repository(string $hoy = '2026-12-23'): SolicitudProyectoRepository
    {
        return new SolicitudProyectoRepository($this->db, $hoy);
    }

    /** Así está casi todo el banco: la meta termina en un espacio ("4.2.3. "). */
    public function test_acepta_y_conserva_una_meta_que_en_el_banco_termina_en_espacio(): void
    {
        $this->proyecto();
        $this->db->table('plan_banco_proyectos_det')->update(['meta' => '24.1 ']);
        $renglon = static fn (string $meta): array => ['renglones' => [['proyecto' => 1, 'indicador' => '240900100', 'meta' => $meta, 'fuente' => '1.1', 'medio_pago' => 'CSF', 'valor' => '600']]];

        $id = $this->solicitudes()->crear(self::nueva(cambios: $renglon('24.1 ')), self::auditoria(), 'prueba');
        $this->assertSame('24.1 ', $this->db->table('plan_solicitud_proyectos_det')->where('solicitud_id', $id)->value('meta'));
        $this->assertSame('Señalizar vías', $this->repository()->documento($id)['detalle'][0]['indicadores_seleccionados'][0]['metas_seleccionadas'][0]['nombre']);
        $this->certificar($id);

        // Y si llega sin el espacio, es la misma.
        $this->assertGreaterThan($id, $this->solicitudes()->crear(self::nueva(cambios: $renglon('24.1')), self::auditoria(), 'prueba'));
    }

    public function test_crea_la_solicitud_con_su_detalle_y_su_auditoria(): void
    {
        $this->proyecto();

        $id = $this->solicitar();

        $documento = $this->repository()->documento($id);
        $this->assertSame([700.0, '2027-03-31', 'S'], [(float) $documento['total'], $documento['fecha_vencimiento'], $documento['estado']]);
        $impresa = SolicitudProyecto::fromRow($documento);
        $this->assertSame('Secretaría de Obras', $impresa->area);
        $this->assertSame([self::BPIN, 700.0], [$impresa->componentes[0]->bpin, $impresa->componentes[0]->total]);
        $indicador = $impresa->componentes[0]->indicadores[0];
        $this->assertSame(['Pintar'], $indicador['actividades']);
        $this->assertSame(['Señalizar vías', '30'], [$indicador['metas'][0]['nombre'], $indicador['metas'][0]['programada']]);
        $this->assertSame([600.0, 100.0], array_column($indicador['metas'][0]['fuentes'], 'valor'));

        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['crear', (string) $id], [$accion, $consecutivo]);
        $this->assertStringContainsString('Total|700.00', $detalle);
        $this->assertStringContainsString('Recurso|'.self::BPIN.'|240900100|24.1|1.1|CSF|600.00', $detalle);
        $this->assertStringContainsString('Actividad|'.self::BPIN.'|240900100|Pintar', $detalle);
    }

    public function test_los_nombres_son_los_del_ano_de_la_solicitud(): void
    {
        $this->proyecto();
        $id = $this->solicitar();

        $documento = $this->repository('2027-06-01')->documento($id);

        $this->assertSame(['V', 30.0], [$documento['estado_visible'], $documento['renglones'][0]->programada]);
    }

    public function test_cada_recurso_debe_ser_del_proyecto_en_ese_ano(): void
    {
        $this->proyecto();
        $otroAno = ['fecha' => '2027-01-10'];

        $this->rechaza(fn () => $this->solicitudes()->crear(self::nueva(['9.9' => 10]), self::auditoria(), 'p'), InvalidSolicitudProyecto::class, 'renglones', 'plan_solicitud_proyectos_cab');
        $this->rechaza(fn () => $this->solicitudes()->crear(self::nueva(cambios: $otroAno), self::auditoria(), 'p'), InvalidSolicitudProyecto::class, 'renglones', 'plan_solicitud_proyectos_cab');
        $this->rechaza(fn () => $this->solicitudes()->crear(self::nueva(cambios: ['solicita' => '9']), self::auditoria(), 'p'), InvalidSolicitudProyecto::class, 'solicita', 'plan_solicitud_proyectos_cab');
        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 0]);
        $this->rechaza(fn () => $this->solicitar(), InvalidSolicitudProyecto::class, 'renglones', 'plan_solicitud_proyectos_cab');
    }

    public function test_editar_reemplaza_el_detalle_y_audita_solo_lo_que_cambio(): void
    {
        $this->proyecto();
        $id = $this->solicitar();

        $this->solicitudes()->actualizar($id, self::nueva(['1.1' => 600, '1.2' => 250], ['acuerdo' => '8', 'futuras' => [['vigencia' => '2027', 'sector' => '24', 'fuente' => 'SGP', 'proyecto' => self::BPIN, 'valor' => '40']]]), self::auditoria(), 'p');

        $this->assertSame([600.0, 250.0], $this->db->table('plan_solicitud_proyectos_det')->orderBy('id')->pluck('valor')->map(floatval(...))->all());
        $auditoria = $this->ultimaAuditoria();
        $this->assertSame('editar', $auditoria->accion);
        $this->assertStringContainsString('Total|700.00 → 850.00', $auditoria->detalle);
        $this->assertStringContainsString('Eliminada|Recurso|'.self::BPIN.'|240900100|24.1|1.2|CSF|100.00', $auditoria->detalle);
        $this->assertStringContainsString('Agregada|Vigencia futura 2027', $auditoria->detalle);
        $this->assertStringNotContainsString('|1.1|', $auditoria->detalle);
    }

    public function test_si_falla_al_editar_no_se_pierde_el_detalle(): void
    {
        $this->proyecto();
        $id = $this->solicitar();
        $this->db->statement('DROP TABLE plan_solicitud_proyectos_cab_vigencias_futuras');

        try {
            $this->solicitudes()->actualizar($id, self::nueva(['1.1' => 1]), self::auditoria(), 'p');
            $this->fail('Se esperaba un error.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame(2, $this->db->table('plan_solicitud_proyectos_det')->count());
        }
    }

    public function test_una_certificada_no_se_edita_ni_se_anula(): void
    {
        $this->proyecto();
        $id = $this->solicitar();
        $this->certificar($id);

        foreach ([fn () => $this->solicitudes()->actualizar($id, self::nueva(), self::auditoria(), 'p'), fn () => $this->solicitudes()->anular($id, self::auditoria(), 'p')] as $accion) {
            try {
                $accion();
                $this->fail('Se esperaba un error.');
            } catch (InvalidSolicitudProyecto $error) {
                $this->assertStringContainsString('certificado 1 de 2026', $error->getMessage());
            }
        }
        $this->assertSame('A', $this->estadoSolicitud($id));
    }

    public function test_anular_deja_el_cambio_de_estado_y_no_se_repite(): void
    {
        $this->proyecto();
        $id = $this->solicitar();

        $this->solicitudes()->anular($id, self::auditoria(), 'p');

        $this->assertSame('N', $this->estadoSolicitud($id));
        $this->assertStringContainsString('Estado|Pendiente de certificar → Anulada', $this->ultimaAuditoria()->detalle);
        $this->expectException(InvalidSolicitudProyecto::class);
        $this->solicitudes()->anular($id, self::auditoria(), 'p');
    }

    public function test_busca_por_estado_certificado_y_texto(): void
    {
        $this->proyecto();
        $certificada = $this->solicitar(['1.1' => 100]);
        $this->solicitar(['1.1' => 200]);
        $this->certificar($certificada);
        $numeros = fn (array $filtros, string $hoy = '2026-12-23'): array => array_column($this->repository($hoy)->search(SolicitudProyectoSearch::fromInput($filtros))['rows'], 'number');

        $this->assertSame([2, 1], $numeros([]));
        $this->assertSame([2], $numeros(['estado' => 'S']));
        $this->assertSame([2], $numeros(['estado' => 'V'], '2027-06-01'));
        $this->assertSame([1], $numeros(['certificado' => '1', 'fecha_inicial' => '2030-01-01']));
        $this->assertSame([2, 1], $numeros(['texto' => 'seguras', 'fecha_inicial' => '2030-01-01']));
        $this->assertSame([], $numeros(['fecha_inicial' => '2030-01-01']));
        $this->assertSame([2], $numeros(['valor' => '200.00', 'programa' => '2409', 'area' => '1']));
        $this->assertSame([1], $numeros(['numero' => '1', 'estado' => 'S']));
        $totales = $this->repository()->statusTotals(SolicitudProyectoSearch::fromInput([]));
        $this->assertSame(['count' => 1, 'amount' => 200.0], $totales['S']);
        $this->assertSame(['count' => 1, 'amount' => 100.0], $totales['A']);
        $this->assertSame(0, $totales['V']['count']);
    }
}
