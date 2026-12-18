<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

/**
 * Catalogs, a pending CDP request (id 1, number 366 of 2026, from area 4)
 * and helpers to seed requests and their lines, over CdpBasicoDatabase.
 */
trait SolicitudCdpSeeds
{
    private const string INVESTMENT_ACCOUNT = '2.3.2.02.02.009';

    private const string OPERATING_ACCOUNT = '2.1.2.02.01.003';

    private const string PROJECT = '202500000039396';

    private const string PROGRAM = '330105300';

    private const string SOURCE = '1.2.1.0.00';

    private function requestDatabase(): void
    {
        $this->cdpDatabase();
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'N']);
        $this->seed('ccpet_funciones', ['id' => 4, 'nombre' => 'Cdp']);
        foreach ([[1, 'Funcionamiento', '2.1'], [2, 'Servicio de la deuda', '2.2'], [3, 'Inversion', '2.3']] as [$id, $name, $prefix]) {
            $this->seed('ccpettipo_gasto', ['id' => $id, 'nombre' => $name, 'inicio_cuenta' => $prefix, 'estado' => 'S']);
        }
        $this->seed('pptoseccion_presupuestal', ['id_seccion_presupuestal' => '16', 'id_unidad_ejecutora' => '01', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S', 'aesgpriet' => '', 'vigencia' => 2026]);
        $this->seed('ccpet_vigenciadelgasto', ['id' => 1, 'codigo' => '1', 'nombre' => 'Vigencia actual', 'version' => '1']);
        foreach ([[self::INVESTMENT_ACCOUNT, 'Servicios para la comunidad'], [self::OPERATING_ACCOUNT, 'Papelería']] as [$code, $name]) {
            $this->seed('cuentasccpet', ['codigo' => $code, 'nombre' => $name, 'padre' => '', 'nivel' => 9, 'version' => 1, 'tipo' => 'C', 'municipio' => 1, 'departamento' => 1]);
        }
        $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => self::SOURCE, 'nombre' => 'Libre destinación', 'version' => '1', 'concuipocpc' => '']);
        $this->seed('ccpetservicios', ['grupo' => '96220', 'padre' => '9622', 'titulo' => 'Artes escénicas', 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);
        $this->seed('ccpproyectospresupuesto', ['id' => 345, 'idunidadej' => '16', 'codigo' => self::PROJECT, 'vigencia' => 2026, 'nombre' => 'Promoción cultural', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);
        $this->seed('ccpetproductos', [
            'cod_producto' => '3301053', 'producto' => 'Servicio de promoción', 'descripcion' => '', 'medio_a_traves' => '', 'codigo_indicador' => self::PROGRAM,
            'indicador_producto' => 'Eventos realizados', 'unidad_medida' => '', 'indicador_principal' => '', 'version' => 1, 'concuipom1' => '', 'concuipom2' => '',
        ]);
        $this->seed('ccpetsectores', ['codigo' => '33', 'nombre' => 'CULTURA', 'aplicacion' => '', 'version' => 1]);
        $this->seed('ccpetprogramas', ['codigo' => '3301', 'nombre' => 'Promoción y acceso', 'codigo_subprograma' => '1603', 'nombre_subprograma' => 'Arte y cultura', 'aplicacion' => '', 'version' => 1]);
        $this->seed('planacareas', ['codarea' => 4, 'nombrearea' => 'SECRETARIA DE GOBIERNO', 'codpadrearea' => 0, 'estado' => 'S']);
    }

    /**
     * 1000 on the investment line (project, program, source) and 1000 on
     * the operating account, for 2026.
     */
    private function requestBudget(): void
    {
        $this->seed('ccpproyectospresupuesto_presupuesto', [
            'codproyecto' => 345, 'id_fuente' => self::SOURCE, 'medio_pago' => 'CSF', 'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '',
            'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '', 'valorcsf' => 1000,
            'valorssf' => 0, 'estado' => 'S', 'indicador_producto' => self::PROGRAM, 'metas' => '', 'politicas_publicas' => '', 'vigencia_gasto' => '1', 'detalle_sectorial' => '',
        ]);
        $this->seed('ccpetinicialgastosfun', [
            'cuenta' => self::OPERATING_ACCOUNT, 'fuente' => self::SOURCE, 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 1000, 'finalizar' => 'S',
        ]);
    }

    /**
     * @param  array<string, int|float|string>  $values
     */
    private function seedRequest(array $values = []): void
    {
        $this->seed('plan_solicitud_cdp', [
            'id' => 1, 'vigencia' => '2026', 'consecutivo' => 366, 'fecha_solicitud' => '2026-12-05', 'fecha_vencimiento' => '2027-04-04',
            'id_area_solicitante' => 4, 'id_paa' => 0, 'tipo_presupuesto' => 2, 'tipo_gasto' => '', 'sector' => '33', 'tipo_contrato_o_acto' => 1,
            'tipo_contrato' => 4, 'numero_acto' => 0, 'fecha_acto' => '2026-12-05', 'objeto' => 'Apertura navideña', 'estado' => 'S', 'tipo_cdp' => 0,
            'numero_vigencia_futura' => '', 'objeto_vigencia_futura' => '', 'total_vigencia_futura' => 0, ...$values,
        ]);
    }

    /**
     * An investment line of request 1 by default.
     *
     * @param  array<string, int|float|string>  $values
     */
    private function seedRequestLine(array $values = []): void
    {
        $this->seed('plan_solicitud_cdp_det', [
            'id_solicitud_cdp' => 1, 'tipo_presupuesto' => 2, 'dependencia' => '16', 'medio_pago' => 'CSF', 'id_vig_gasto' => 1,
            'cuenta' => self::INVESTMENT_ACCOUNT, 'fuente' => self::SOURCE, 'cpc' => '96220', 'indicador' => self::PROGRAM, 'id_bpin' => 345,
            'id_detalle_sectorial' => '0', 'id_politica_publica' => 1, 'valor' => 600, 'id_sectorial_gasto' => '0', 'meta' => '', ...$values,
        ]);
    }
}
