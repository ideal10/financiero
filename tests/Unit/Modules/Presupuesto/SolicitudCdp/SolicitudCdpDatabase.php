<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\SolicitudCdp\LineaSolicitud;
use Tests\Unit\Modules\Presupuesto\Cdp\CdpBasicoDatabase;
use Tests\Unit\Modules\Presupuesto\Cdp\SolicitudCdpSeeds;

/**
 * The CDP request catalogs and budget of SolicitudCdpSeeds plus the tables
 * only the request screens read (procurement plan, sectoral codes, public
 * policies, future years) and the `configbasica` columns they use, with
 * the columns of production (keys left out).
 */
trait SolicitudCdpDatabase
{
    use CdpBasicoDatabase;
    use SolicitudCdpSeeds;

    private const array REQUEST_TABLES = [
        'plan_solicitud_cdp_vigencias_futuras' => 'CREATE TABLE `plan_solicitud_cdp_vigencias_futuras` ( `id` int(11) NOT NULL AUTO_INCREMENT, `solicitud_id` int(11) NOT NULL, `vigencia` varchar(4) NOT NULL, `sector` text NOT NULL, `proyecto` text NOT NULL, `fuente` text NOT NULL, `valor` double NOT NULL, PRIMARY KEY (`id`) )',
        'contraplancompras' => 'CREATE TABLE `contraplancompras` ( `codplan` varchar(11) NOT NULL, `vigencia` varchar(4) NOT NULL, `fecharegistro` date NOT NULL, `codelaboradopor` varchar(20) NOT NULL, `codigosunspsc` text NOT NULL, `descripcion` varchar(800) NOT NULL, `fechaestinicio` date NOT NULL, `duracionest` varchar(20) NOT NULL, `modalidad` varchar(2) NOT NULL, `fuente` varchar(800) NOT NULL, `valortotalest` double NOT NULL, `valorestvigactual` double NOT NULL, `requierevigfut` varchar(2) NOT NULL, `estadovigfut` varchar(14) NOT NULL, `estado` varchar(1) NOT NULL, `contacto_respon` varchar(80) NOT NULL, `clasificador` varchar(800) NOT NULL, `id` int(11) NOT NULL AUTO_INCREMENT, `dias` int(11) NOT NULL DEFAULT 0, PRIMARY KEY (`id`) )',
        'plan_modalidad_seleccion' => 'CREATE TABLE `plan_modalidad_seleccion` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` int(11) NOT NULL, `nombre` varchar(200) NOT NULL, PRIMARY KEY (`id`) )',
        'plan_fuentes_paa' => 'CREATE TABLE `plan_fuentes_paa` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` int(11) NOT NULL, `nombre` text NOT NULL, PRIMARY KEY (`id`) )',
        'ppto_codigos_sectoriales' => 'CREATE TABLE `ppto_codigos_sectoriales` ( `codigo` varchar(10) NOT NULL, `concepto` varchar(150) NOT NULL, `grupo` varchar(100) NOT NULL, `sector` varchar(50) NOT NULL )',
        'cuipo_sec_prog_gastos' => 'CREATE TABLE `cuipo_sec_prog_gastos` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(100) NOT NULL, `concepto` varchar(500) NOT NULL, PRIMARY KEY (`id`) )',
        'plan_banco_proyectos' => 'CREATE TABLE `plan_banco_proyectos` ( `id` int(11) NOT NULL AUTO_INCREMENT, `bpin` varchar(200) NOT NULL, `dependencia` varchar(2) NOT NULL, PRIMARY KEY (`id`) )',
        'plan_solicitud_proyectos_cab' => 'CREATE TABLE `plan_solicitud_proyectos_cab` ( `id` int(11) NOT NULL AUTO_INCREMENT, `solicita` int(11) NOT NULL, `numero_vigencia_futura` text NOT NULL, `objeto_vigencia_futura` text NOT NULL, PRIMARY KEY (`id`) )',
        'plan_solicitud_proyectos_det' => 'CREATE TABLE `plan_solicitud_proyectos_det` ( `id` int(11) NOT NULL AUTO_INCREMENT, `solicitud_id` int(11) NOT NULL, `valor` double NOT NULL, `fuente` varchar(100) NOT NULL, `meta` varchar(100) NOT NULL, `indicador` varchar(20) NOT NULL, `banco_proyecto_id` int(11) NOT NULL, `medio_pago` varchar(3) NOT NULL, PRIMARY KEY (`id`) )',
        'plan_solicitud_proyectos_cab_vigencias_futuras' => 'CREATE TABLE `plan_solicitud_proyectos_cab_vigencias_futuras` ( `id` int(11) NOT NULL AUTO_INCREMENT, `solicitud_id` int(11) NOT NULL, `vigencia` varchar(4) NOT NULL, `sector` text NOT NULL, `proyecto` text NOT NULL, `fuente` text NOT NULL, `valor` double NOT NULL, PRIMARY KEY (`id`) )',
        'contrasolicitudproyecto' => 'CREATE TABLE `contrasolicitudproyecto` ( `codigo` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(20) NOT NULL, `estado` varchar(20) NOT NULL, `fecha` varchar(50) NOT NULL, `observaciones` varchar(900) NOT NULL, `solicitud_id` int(11) NOT NULL, `consecutivo` int(11) NOT NULL, PRIMARY KEY (`codigo`) )',
        'ccpet_politicapublica' => 'CREATE TABLE `ccpet_politicapublica` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(50) NOT NULL, `nombre` varchar(300) NOT NULL, `observacion` varchar(50) NOT NULL, `version` varchar(5) NOT NULL, PRIMARY KEY (`id`) )',
    ];

    /**
     * The request database with function "Solicitud Cdp" (2), a municipal
     * general entity that budgets by area, and the budget of SolicitudCdpSeeds.
     */
    private function solicitudDatabase(string $order = 'Mnpal'): void
    {
        $this->requestDatabase();
        foreach (self::REQUEST_TABLES as $create) {
            $this->db->statement($create);
        }
        $this->db->statement("ALTER TABLE `configbasica` ADD `estado` varchar(1) NOT NULL DEFAULT 'S', ADD `area` varchar(1) NOT NULL DEFAULT 'S', ADD `orden` varchar(10) NOT NULL DEFAULT '', ADD `tipo_entidad` varchar(5) NOT NULL DEFAULT ''");
        $this->db->table('configbasica')->update(['orden' => $order, 'tipo_entidad' => 'EG']);
        $this->seed('ccpet_funciones', ['id' => 2, 'nombre' => 'Solicitud Cdp']);
        $this->requestBudget();
    }

    /**
     * Un certificado de proyecto de 2026 sobre el rubro de inversión de
     * SolicitudCdpSeeds; cada valor es una meta de ese rubro.
     *
     * @param  list<float>  $valores
     * @param  array<string, int|string>  $cambios
     */
    private function certificado(int $codigo = 1, array $valores = [600], array $cambios = []): void
    {
        $this->db->table('plan_banco_proyectos')->insertOrIgnore(['id' => 9, 'bpin' => self::PROJECT, 'dependencia' => '16']);
        $this->seed('plan_solicitud_proyectos_cab', ['id' => 100 + $codigo, 'solicita' => 4, 'numero_vigencia_futura' => '', 'objeto_vigencia_futura' => '']);
        foreach ($valores as $meta => $valor) {
            $this->seed('plan_solicitud_proyectos_det', ['solicitud_id' => 100 + $codigo, 'valor' => $valor, 'fuente' => self::SOURCE, 'meta' => "33.{$meta} ", 'indicador' => self::PROGRAM, 'banco_proyecto_id' => 9, 'medio_pago' => 'CSF']);
        }
        $this->seed('contrasolicitudproyecto', ['codigo' => $codigo, 'vigencia' => '2026', 'estado' => 'CE', 'fecha' => '2026-12-01', 'observaciones' => 'Festival del barrio ', 'solicitud_id' => 100 + $codigo, 'consecutivo' => 50 + $codigo, ...$cambios]);
    }

    /**
     * Un certificado del plan de adquisiciones de 2026, número 300 más su id,
     * sobre la entrada 7 del plan (código 15).
     *
     * @param  array<string, float|int|string|null>  $cambios
     */
    private function certificadoPaa(int $id = 1, float $valor = 5000, array $cambios = []): void
    {
        $this->db->table('contraplancompras')->insertOrIgnore([
            'id' => 7, 'codplan' => '15', 'vigencia' => '2026', 'fecharegistro' => '2026-01-01', 'codelaboradopor' => '', 'codigosunspsc' => '', 'descripcion' => 'Papelería',
            'fechaestinicio' => '2026-01-01', 'duracionest' => '', 'modalidad' => '1', 'fuente' => '2', 'valortotalest' => 10, 'valorestvigactual' => 10,
            'requierevigfut' => '', 'estadovigfut' => '', 'estado' => 'S', 'contacto_respon' => 'X', 'clasificador' => '',
        ]);
        $this->seed('inve_certificado_paa', [
            'id' => $id, 'vigencia' => '2026', 'codigo' => 300 + $id, 'codigo_paa' => 15, 'fecha' => '2026-11-01', 'descripcion' => 'Papelería', 'valor_solicitado' => $valor, 'estado' => 'S',
            'paa_descripcion' => 'Papelería', 'paa_modalidad' => 'CONTRATACION_DIRECTA', 'paa_responsable' => 'ANA    GOBIERNO', ...$cambios,
        ]);
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 337, 1, '10.0.0.1', '2026-12-18 10:00:00'), '900', 'Ana', 'SOLICITUD DE CDP');
    }

    /**
     * The investment line of SolicitudCdpSeeds' budget (1000 available).
     */
    private function investmentLineWith(float $value = 600, array $overrides = []): LineaSolicitud
    {
        return LineaSolicitud::fromInput([
            'budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => self::INVESTMENT_ACCOUNT,
            'source' => self::SOURCE, 'cpc' => '96220', 'value' => (string) $value, 'program' => self::PROGRAM, 'project' => self::PROJECT,
            'project_id' => '345', 'goal' => '', 'sectoral_detail' => '0', 'sectoral_expense' => '0', 'public_policy' => '1', ...$overrides,
        ]);
    }

    /**
     * The operating line of SolicitudCdpSeeds' budget (1000 available).
     */
    private function operatingLine(float $value = 300, array $overrides = []): LineaSolicitud
    {
        return LineaSolicitud::fromInput([
            'budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => self::OPERATING_ACCOUNT,
            'source' => self::SOURCE, 'cpc' => '', 'value' => (string) $value, ...$overrides,
        ]);
    }
}
