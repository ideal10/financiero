<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Auditoria;

use Modules\Planeacion\Auditoria\RegistroAuditado;
use Modules\Planeacion\Auditoria\RegistrosAuditados;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class RegistrosAuditadosTest extends TestCase
{
    use PlaneacionTables;

    private function registros(): RegistrosAuditados
    {
        return new RegistrosAuditados($this->db);
    }

    /** El plan indicativo 1, con una meta y un indicador sin metas. */
    private function plan(): void
    {
        $this->usarPlan();
        $this->db->table('ccpetsectores')->insert(['codigo' => '19', 'nombre' => 'Salud']);
        $this->db->table('ccpetprogramas')->insert(['codigo' => '1905', 'nombre' => 'Salud pública']);
        $this->db->table('plan_indicativo_det_indicadores')->insert([['plan_id' => 1, 'codigo' => '190500100', 'nombre' => 'Campañas'], ['plan_id' => 1, 'codigo' => '190500200', 'nombre' => 'Visitas']]);
        $this->db->table('plan_indicativo_det_metas')->insert($this->meta('[{"periodo":2026,"cantidad":"30","observaciones":"rural"},{"periodo":"2027","cantidad":0,"observaciones":""}]'));
    }

    /** @return array<string, mixed> */
    private function meta(string $cuatrenio): array
    {
        return ['plan_id' => 1, 'indicador' => '190500100', 'codigo' => '19.1', 'nombre' => 'Hacer campañas', 'cantidad' => 1000, 'linea_base' => 2.5, 'tipo_linea' => 'reduccion', 'tendencia' => 'no acumulada', 'cuatrenio' => $cuatrenio];
    }

    private function proyecto(): int
    {
        $this->db->table('pptouniejecu')->insert(['id_cc' => '16', 'nombre' => 'Administración central']);
        $this->db->table('planacareas')->insert(['nombrearea' => 'Secretaría de Salud']);
        $id = (int) $this->db->table('plan_banco_proyectos')->insertGetId([
            'pdt_id' => 1, 'bpin' => '2024506830001', 'objeto' => 'VÍAS', 'estado_proyecto' => 'viabilizado', 'sector' => '24', 'programa' => '2409', 'subprograma' => '24090600',
            'seccion' => '16', 'dependencia' => '01', 'fecha_registro' => '2026-01-05', 'responsable' => 1,
        ]);
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => $id, 'inicial' => 1000, 'adicion' => 500.5, 'valor' => 1500.5, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.2.4', 'medio_pago' => 'CSF', 'vigencia' => '2026']);
        $this->db->table('plan_banco_proyectos_det_actividades')->insert(['banco_proyecto_id' => $id, 'indicador' => '240900100', 'descripcion' => 'Señalizar']);

        return $id;
    }

    public function test_un_plan_indicativo_nuevo_se_guarda_entero(): void
    {
        $this->plan();

        $detalle = $this->registros()->planIndicativo(1)->creado();

        $this->assertSame(['Plan de desarrollo' => 'PLAN UNO', 'Sector' => '19 - Salud', 'Programa' => '1905 - Salud pública', 'Líneas estratégicas' => 'SOCIAL', 'Estado' => 'Activo'], $detalle->header);
        $this->assertSame([
            ['190500100 - Campañas', '19.1 - Hacer campañas', 'No acumulada', 'Reducción', '2.5', '1,000', '2026: 30 (rural); 2027: 0'],
            ['190500200 - Visitas', 'Sin metas', '', '', '', '', ''],
        ], $detalle->rows);
    }

    public function test_al_editar_un_plan_indicativo_solo_sale_lo_que_cambio(): void
    {
        $this->plan();
        $antes = $this->registros()->planIndicativo(1);
        $this->db->table('plan_indicativo_det_lineas')->insert(['plan_id' => 1, 'linea_id' => 2]);
        $this->db->table('plan_indicativo_det_metas')->update(['cuatrenio' => '[{"periodo":2026,"cantidad":40,"observaciones":""}]']);

        $detalle = $this->registros()->planIndicativo(1)->cambiosDesde($antes);

        $this->assertSame(['Plan indicativo' => '1905 - Salud pública', 'Líneas estratégicas' => 'SOCIAL → SOCIAL, AMBIENTE'], $detalle->header);
        $this->assertSame(['Eliminada', 'Agregada'], array_column($detalle->rows, 0));
        $this->assertSame(['2026: 30 (rural); 2027: 0', '2026: 40'], array_column($detalle->rows, 7));
    }

    /** El modelo borra y vuelve a crear las metas; el formulario manda unas cantidades como texto. */
    public function test_guardar_sin_cambiar_nada_lo_dice(): void
    {
        $this->plan();
        $antes = $this->registros()->planIndicativo(1);
        $this->db->table('plan_indicativo_det_metas')->delete();
        $this->db->table('plan_indicativo_det_metas')->insert($this->meta('[{"periodo":"2026","cantidad":30,"observaciones":"rural"},{"periodo":2027,"cantidad":"0","observaciones":""}]'));

        $detalle = $this->registros()->planIndicativo(1)->cambiosDesde($antes);

        $this->assertSame(['Plan indicativo' => '1905 - Salud pública', 'Cambios' => 'Ninguno'], $detalle->header);
        $this->assertSame([], $detalle->rows);
    }

    public function test_un_proyecto_nuevo_lleva_sus_fuentes_y_actividades(): void
    {
        $detalle = $this->registros()->proyecto($this->proyecto())->creado();

        $this->assertSame('2024506830001', $detalle->header['Código BPIN']);
        $this->assertSame('16 - Administración central', $detalle->header['Sección']);
        $this->assertSame('Secretaría de Salud', $detalle->header['Responsable']);
        $this->assertSame('24', $detalle->header['Sector'], 'sin nombre en el catálogo queda el código');
        $this->assertSame('1,500.50', $detalle->header['Valor del proyecto']);
        $this->assertSame([
            ['Fuente', '240900100', '24.1', '2026', '1.2.4', 'CSF', '1,000.00', '500.50', '0.00', '0.00', '0.00', '1,500.50'],
            ['Actividad', '240900100', 'Señalizar', '', '', '', '', '', '', '', '', ''],
        ], $detalle->rows);
    }

    public function test_al_editar_un_proyecto_sale_el_bpin_y_la_fuente_que_cambiaron(): void
    {
        $id = $this->proyecto();
        $antes = $this->registros()->proyecto($id);
        $this->db->table('plan_banco_proyectos')->update(['bpin' => '2024506830002']);
        $this->db->table('plan_banco_proyectos_det')->update(['vigencia' => '2027']);

        $detalle = $this->registros()->proyecto($id)->cambiosDesde($antes);

        $this->assertSame(['Proyecto' => '2024506830001 - VÍAS', 'Código BPIN' => '2024506830001 → 2024506830002'], $detalle->header);
        $this->assertSame([
            ['Eliminada', 'Fuente', '240900100', '24.1', '2026', '1.2.4', 'CSF', '1,000.00', '500.50', '0.00', '0.00', '0.00', '1,500.50'],
            ['Agregada', 'Fuente', '240900100', '24.1', '2027', '1.2.4', 'CSF', '1,000.00', '500.50', '0.00', '0.00', '0.00', '1,500.50'],
        ], $detalle->rows);
    }

    public function test_una_inscripcion_al_crear_y_al_editar(): void
    {
        $id = (int) $this->db->table('plan_inscripcion_proyectos')->insertGetId(['banco_proyecto_id' => $this->proyecto(), 'fecha' => '2026-02-01', 'vigencia' => 2026, 'valor' => 1000]);
        $antes = $this->registros()->inscripcion($id);

        $this->assertSame(['Proyecto' => '2024506830001 - VÍAS', 'Código en el banco' => '1', 'Fecha de inscripción' => '2026-02-01', 'Vigencia' => '2026', 'Valor inscrito' => '1,000.00'], $antes->creado()->header);

        $this->db->table('plan_inscripcion_proyectos')->update(['valor' => 1500.5]);
        $this->assertSame(['Inscripción' => '2024506830001 - VÍAS', 'Valor inscrito' => '1,000.00 → 1,500.50'], $this->registros()->inscripcion($id)->cambiosDesde($antes)->header);
    }

    public function test_sin_lineas_no_hay_columnas(): void
    {
        $this->assertSame([], (new RegistroAuditado([], ['Campo' => 'x'], ['Tipo'], []))->creado()->columns);
    }
}
