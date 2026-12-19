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
