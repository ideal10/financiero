<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\CertificadoParaSolicitud;
use Modules\Presupuesto\SolicitudCdp\CertificadosProyectoQuery;
use PHPUnit\Framework\TestCase;

final class CertificadosProyectoQueryTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    private function query(): CertificadosProyectoQuery
    {
        return new CertificadosProyectoQuery($this->db);
    }

    public function test_trae_el_rubro_como_lo_tiene_presupuesto_sumando_las_metas_que_lo_comparten(): void
    {
        $this->certificado(1, [400, 200]);
        $this->seed('plan_solicitud_proyectos_cab_vigencias_futuras', ['solicitud_id' => 101, 'vigencia' => '2027', 'sector' => '33', 'proyecto' => 'P', 'fuente' => 'F', 'valor' => 80]);

        $certificado = $this->query()->deVigencia('2026')[0];

        $this->assertSame([1, 51, 'Festival del barrio', '4', 'SECRETARIA DE GOBIERNO', 600.0, 600.0, 80.0], [
            $certificado->id, $certificado->consecutivo, $certificado->objeto, $certificado->area, $certificado->nombreArea, $certificado->certificado(), $certificado->porSolicitar(), $certificado->futuras->total(),
        ]);
        $this->assertSame([$this->investmentLineWith()->budgetKey()], array_keys($certificado->rubros));
        $linea = $certificado->toArray()['lines'][0]['line'];
        $this->assertSame(['', '1', 345, 1, 'Promoción cultural', 'Eventos realizados', 'Libre destinación', 'ADMINISTRACION CENTRAL'], [
            $linea['account'], $linea['expenseValidity'], $linea['projectId'], $linea['certificate'], $linea['names']['project'], $linea['names']['program'], $linea['names']['source'], $linea['names']['budgetSection'],
        ]);
    }

    public function test_separa_las_metas_que_presupuesto_tiene_aparte(): void
    {
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '33.0']);
        $this->certificado(1, [400, 200]);

        $rubros = array_values($this->query()->deVigencia('2026')[0]->rubros);

        $this->assertSame([['33.0', 400.0], ['', 200.0]], array_map(static fn ($rubro): array => [$rubro->linea->goal, $rubro->linea->value], $rubros));
    }

    public function test_descuenta_lo_pedido_en_solicitudes_sin_anular_menos_la_que_se_edita(): void
    {
        $this->certificado(1);
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 250, 'certificado_id' => 1]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'estado' => 'N']);
        $this->seedRequestLine(['id_solicitud_cdp' => 2, 'valor' => 100, 'certificado_id' => 1]);

        $this->assertSame(350.0, $this->query()->deVigencia('2026')[0]->porSolicitar());
        $this->assertSame(600.0, $this->query()->deVigencia('2026', 1)[0]->porSolicitar());
        $this->assertSame([['number' => 366, 'year' => '2026']], $this->query()->solicitudesDe(1));
        $this->assertSame([], $this->query()->solicitudesDe(2));
    }

    public function test_avisa_las_solicitudes_sin_certificado_que_piden_lo_mismo(): void
    {
        $this->certificado(1);
        $this->certificado(2, [500]);
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 600]);

        $parecidas = fn (?int $solicitud = null): array => array_column(array_map(static fn (CertificadoParaSolicitud $certificado): array => [$certificado->consecutivo, $certificado->parecidas], $this->query()->deVigencia('2026', $solicitud)), 1, 0);

        $this->assertSame([52 => [], 51 => [366]], $parecidas());
        $this->assertSame([52 => [], 51 => []], $parecidas(1), 'La que se edita no se avisa a sí misma');
    }

    public function test_la_lista_solo_trae_los_vigentes_del_año_y_por_id_tambien_los_anulados(): void
    {
        $this->certificado(1, [600], ['estado' => 'N']);
        $this->certificado(2, [600], ['vigencia' => '2025']);

        $this->assertSame([], $this->query()->deVigencia('2026'));
        $this->assertSame([1 => false, 2 => true], array_map(static fn (CertificadoParaSolicitud $certificado): bool => $certificado->vigente, $this->query()->deIds([0, 1, 2, 2])));
        $this->assertSame([], $this->query()->deIds([0]));
    }
}
