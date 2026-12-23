<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion;

use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoRecorder;
use Modules\Planeacion\CertificadoProyecto\NuevoCertificado;
use Modules\Planeacion\SolicitudProyecto\NuevaSolicitud;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoRecorder;

/**
 * Un proyecto inscrito (1) con dos recursos de $1.000 y $500 en 2026, un
 * presupuesto igual, y cómo pedirlo y certificarlo. Hoy es 23/12/2026.
 */
trait CicloDeProyecto
{
    use PlaneacionTables;

    private const string BPIN = '2024506830001';

    private const string META = '1|240900100|24.1';

    private function proyecto(): void
    {
        $this->db->table('planacareas')->insert(['nombrearea' => 'Secretaría de Obras']);
        $this->db->table('ccpetsectores')->insert(['codigo' => '24', 'nombre' => 'Transporte']);
        $this->db->table('ccpetprogramas')->insert(['codigo' => '2409', 'nombre' => 'Seguridad vial']);
        $this->db->table('ccpetproductos')->insert(['codigo_indicador' => '240900100', 'indicador_producto' => 'Vías señalizadas', 'unidad_medida' => 'Kilómetros']);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.1', 'nombre' => 'Propios'], ['codigo_fuente' => '1.2', 'nombre' => 'SGP']]);
        $this->usarPlan();
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'indicador' => '240900100', 'codigo' => '24.1', 'nombre' => 'Señalizar vías', 'cuatrenio' => '[{"periodo":"2026","cantidad":"30"},{"periodo":2027,"cantidad":5}]']);
        $this->db->table('plan_banco_proyectos')->insert(['pdt_id' => 1, 'bpin' => self::BPIN, 'objeto' => 'VÍAS SEGURAS', 'estado_proyecto' => 'viabilizado', 'sector' => '24', 'programa' => '2409', 'dependencia' => '01']);
        $this->db->table('ccpproyectospresupuesto')->insert(['idunidadej' => '01', 'codigo' => self::BPIN, 'vigencia' => 2026]);
        foreach (['1.1' => 1000, '1.2' => 500] as $fuente => $valor) {
            $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => $fuente, 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => $valor]);
            $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['codproyecto' => 1, 'id_fuente' => $fuente, 'valorcsf' => $valor, 'valorssf' => 0, 'indicador_producto' => '240900100', 'metas' => '24.1', 'vigencia_gasto' => '1']);
        }
    }

    /**
     * @param  array<string, float|int|string>  $valores  fuente => valor
     * @param  array<string, mixed>  $cambios
     */
    private static function nueva(array $valores = ['1.1' => 600, '1.2' => 100], array $cambios = []): NuevaSolicitud
    {
        return NuevaSolicitud::fromInput($cambios + [
            'fecha' => '2026-12-01',
            'solicita' => '1',
            'objeto' => 'Señalizar el centro',
            'renglones' => array_map(static fn (int|string $fuente): array => ['proyecto' => 1, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => (string) $fuente, 'medio_pago' => 'CSF', 'valor' => (string) $valores[$fuente]], array_keys($valores)),
            'actividades' => [['proyecto' => 1, 'indicador' => '240900100', 'descripcion' => 'Pintar']],
        ]);
    }

    /** @param  array<string, float|int|string>  $valores */
    private function solicitar(array $valores = ['1.1' => 600, '1.2' => 100]): int
    {
        return $this->solicitudes()->crear(self::nueva($valores), self::auditoria(), 'prueba');
    }

    private function certificar(int $solicitud, string $fecha = '2026-12-10', float $cantidad = 10): int
    {
        return $this->certificados()->crear(new NuevoCertificado($solicitud, $fecha, 'Señalizar el centro', [self::META => $cantidad]), self::auditoria(), 'prueba');
    }

    private function cdp(float $valor, string $movimiento = '201', string $fuente = '1.1'): void
    {
        $this->db->table('ccpetcdp_detalle')->insert(['bpim' => self::BPIN, 'seccion_presupuestal' => '01', 'vigencia' => '2026', 'codigo_vigenciag' => '1', 'indicador_producto' => '240900100', 'meta' => '24.1', 'fuente' => $fuente, 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo_mov' => $movimiento]);
    }

    private function solicitudes(): SolicitudProyectoRecorder
    {
        return new SolicitudProyectoRecorder($this->db);
    }

    private function certificados(): CertificadoProyectoRecorder
    {
        return new CertificadoProyectoRecorder($this->db);
    }

    private function estadoSolicitud(int $id): string
    {
        return (string) $this->db->table('plan_solicitud_proyectos_cab')->where('id', $id)->value('estado');
    }

    /** El detalle de la última entrada de auditoría. */
    private function ultimaAuditoria(): \stdClass
    {
        return $this->db->table('auditoria')->orderByDesc('id')->first();
    }
}
