<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\CertificadoPaaParaSolicitud;
use Modules\Presupuesto\SolicitudCdp\CertificadosPaaQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpQuery;
use PHPUnit\Framework\TestCase;

final class CertificadosPaaQueryTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_lista_los_vigentes_del_anio_del_mas_nuevo_al_mas_viejo_con_lo_que_queda_por_solicitar(): void
    {
        $this->certificadoPaa(1, 1000);
        $this->certificadoPaa(2, 600);
        $this->certificadoPaa(3, cambios: ['estado' => 'N']);
        $this->certificadoPaa(4, cambios: ['vigencia' => '2025']);
        $this->seedRequest(['certificado_paa_id' => 1]);
        $this->seedRequestLine(['valor' => 300]);
        $this->seedRequestLine(['valor' => 100]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'certificado_paa_id' => 1, 'estado' => 'N']);
        $this->seedRequestLine(['id_solicitud_cdp' => 2, 'valor' => 500]);

        $this->assertSame([[302, 600.0], [301, 600.0]], $this->disponibles($this->query()->deVigencia('2026')));
        $this->assertSame([[302, 600.0], [301, 1000.0]], $this->disponibles($this->query()->deVigencia('2026', 1)), 'Lo de la solicitud que se edita no cuenta');
        $certificado = $this->query()->deId(1);
        $this->assertSame([7, '15', 'Papelería', 'CONTRATACION DIRECTA', 'ANA GOBIERNO'], [$certificado->paaId, $certificado->paaCodigo, $certificado->objeto, $certificado->modalidad, $certificado->responsable]);
        $this->assertFalse($this->query()->deId(3)->vigente);
        $this->assertNull($this->query()->deId(0));
    }

    public function test_dice_que_solicitudes_sin_certificado_piden_el_mismo_valor_del_mismo_plan(): void
    {
        $this->certificadoPaa(1, 600);
        $this->certificadoPaa(2, 700);
        $contrato = ['id_paa' => 7, 'tipo_contrato_o_acto' => 1];
        $this->seedRequest($contrato);
        $this->seedRequestLine(['valor' => 400]);
        $this->seedRequestLine(['valor' => 200]);
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'id_paa' => 8] + $contrato);
        $this->seedRequestLine(['id_solicitud_cdp' => 2, 'valor' => 700]);

        $this->assertSame([[], [366]], array_column($this->query()->deVigencia('2026'), 'parecidas'));
    }

    public function test_ver_la_solicitud_trae_su_certificado(): void
    {
        $this->certificadoPaa(1, 1000);
        $this->seedRequest(['id_paa' => 7, 'certificado_paa_id' => 1]);
        $this->seedRequestLine(['valor' => 300]);
        $solicitud = fn (): array => (new SolicitudCdpQuery($this->db, new SolicitudCdpCatalog($this->db)))->find(1);

        $this->assertSame([301, 1000.0], [$solicitud()['procurementCertificate']['number'], $solicitud()['procurementCertificate']['available']]);
        $this->db->table('plan_solicitud_cdp')->update(['certificado_paa_id' => 0]);
        $this->assertNull($solicitud()['procurementCertificate']);
    }

    /**
     * @param  list<CertificadoPaaParaSolicitud>  $certificados
     * @return list<array{int, float}>
     */
    private function disponibles(array $certificados): array
    {
        return array_map(static fn (CertificadoPaaParaSolicitud $certificado): array => [$certificado->consecutivo, $certificado->porSolicitar()], $certificados);
    }

    private function query(): CertificadosPaaQuery
    {
        return new CertificadosPaaQuery($this->db);
    }
}
