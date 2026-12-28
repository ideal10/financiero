<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\BancoProyectosRecorder;
use Modules\Planeacion\BancoProyectos\NuevoProyecto;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

/**
 * Los catálogos de un proyecto: el programa 2409 del plan 1 con la meta "24.1 "
 * (el plan la guarda con un espacio al final), las fuentes 1.1 y 1.2, la
 * sección 16 con la dependencia 01 en 2026 y el área 1.
 */
trait BancoDePrueba
{
    use PlaneacionTables;

    private function catalogos(): void
    {
        $this->db->table('planacareas')->insert([['nombrearea' => 'Obras', 'estado' => 'S'], ['nombrearea' => 'Archivo', 'estado' => 'N']]);
        $this->db->table('ccpetsectores')->insert(['codigo' => '24', 'nombre' => 'Transporte']);
        $this->db->table('ccpetprogramas')->insert(['codigo' => '2409', 'nombre' => 'Seguridad vial', 'codigo_subprograma' => '0600', 'nombre_subprograma' => 'Intersubsectorial']);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.1', 'nombre' => 'Propios vieja', 'version' => 1], ['codigo_fuente' => '1.1', 'nombre' => 'Propios', 'version' => 2], ['codigo_fuente' => '1.2', 'nombre' => 'SGP', 'version' => 2]]);
        $this->db->table('pptouniejecu')->insert(['id_cc' => '16', 'nombre' => 'Central']);
        $this->db->table('pptoseccion_presupuestal')->insert(['id_seccion_presupuestal' => '01', 'id_unidad_ejecutora' => '16', 'nombre' => 'Alcaldía', 'vigencia' => '2026']);
        $this->db->table('plan_indicativo_cab')->insert(['pdt_id' => 1, 'sector' => '24', 'programa' => '2409']);
        $this->db->table('plan_indicativo_det_indicadores')->insert(['plan_id' => 1, 'codigo' => '240900100', 'nombre' => 'Vías señalizadas', 'unidad' => 'Kilómetros']);
        $this->db->table('plan_indicativo_det_metas')->insert(['plan_id' => 1, 'indicador' => '240900100', 'codigo' => '24.1 ', 'nombre' => 'Señalizar vías', 'cuatrenio' => '[{"periodo":2026,"cantidad":"30"},{"periodo":2027,"cantidad":0}]']);
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private static function recurso(array $cambios = []): array
    {
        return $cambios + ['indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'inicial' => '1,000.00'];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private static function nuevo(array $cambios = []): NuevoProyecto
    {
        return NuevoProyecto::fromInput($cambios + [
            'bpin' => '2024506830001', 'objeto' => "Vías\n seguras", 'fecha' => '2026-02-01', 'responsable' => '1', 'viabilidad' => 'viabilizado', 'plan' => 1, 'programa' => '2409',
            'seccion' => '16', 'dependencia' => '01', 'recursos' => [self::recurso()], 'actividades' => [['indicador' => '240900100', 'descripcion' => 'Pintar']],
        ]);
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function crear(array $cambios = []): int
    {
        return $this->recorder()->crear(self::nuevo($cambios), self::auditoria(), 'Banco de proyectos');
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function actualizar(int $id, array $cambios, ?string $huella = null): void
    {
        $this->recorder()->actualizar($id, self::nuevo($cambios), $huella ?? $this->recorder()->huella($id), self::auditoria(), 'Banco de proyectos');
    }

    private function recorder(): BancoProyectosRecorder
    {
        return new BancoProyectosRecorder($this->db);
    }

    /** Una solicitud del proyecto por la fuente 1.1 en 2026, con certificado si se pide. */
    private function solicitar(int $proyecto, float $valor = 600, bool $certificada = false, string $estado = 'S'): int
    {
        $id = (int) $this->db->table('plan_solicitud_proyectos_cab')->insertGetId(['fecha_solicitud' => '2026-05-01', 'fecha_vencimiento' => '2026-08-29', 'total' => $valor, 'estado' => $certificada ? 'A' : $estado]);
        $this->db->table('plan_solicitud_proyectos_det')->insert(['solicitud_id' => $id, 'banco_proyecto_id' => $proyecto, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'valor' => $valor]);
        if ($certificada) {
            $this->db->table('contrasolicitudproyecto')->insert(['solicitud_id' => $id, 'estado' => 'CE', 'vigencia' => '2026', 'consecutivo' => 1]);
        }

        return $id;
    }
}
