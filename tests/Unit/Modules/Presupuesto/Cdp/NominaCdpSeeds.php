<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

/**
 * La solicitud de nómina 103 de 2026 (nómina 668, un sueldo de
 * funcionamiento de 1000 en la sección 16) y su parametrización, sobre
 * CdpBasicoDatabase, con las columnas de producción que se leen.
 */
trait NominaCdpSeeds
{
    private const string SALARY_ACCOUNT = '2.1.1.01.01.001.01';

    private const string BONUS_ACCOUNT = '2.1.1.01.01.001.06';

    private const string HEALTH_ACCOUNT = '2.1.1.01.02.002';

    private const string INVESTMENT_ACCOUNT = '2.3.1.01.01.001.01';

    private const string PROJECT = '202500000039396';

    private const string PROGRAM = '330105300';

    private const string SOURCE = '1.2.1.0.00';

    private const string OTHER_SOURCE = '1.2.4.3.03';

    private const array PAYROLL_TABLES = [
        "CREATE TABLE `ccpet_solicitudnomina_cdp_cab` ( `id` int(11) NOT NULL AUTO_INCREMENT, `consecutivo` int(11) NOT NULL, `vigencia` varchar(4) NOT NULL, `descripcion` text NOT NULL, `total` double NOT NULL, `estado` varchar(1) NOT NULL DEFAULT 'S', `id_nom` int(11) NOT NULL, `fecha` date NOT NULL, PRIMARY KEY (`id`) )",
        "CREATE TABLE `humnomina` ( `id_nom` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `estado` varchar(1) NOT NULL, PRIMARY KEY (`id_nom`) )",
        "CREATE TABLE `humnomina_det` ( `id_nom` int(11) NOT NULL, `cedulanit` varchar(30) NOT NULL, `devendias` double NOT NULL, `totaldev` double NOT NULL, `saludemp` double NOT NULL, `pensionemp` double NOT NULL, `cajacf` double NOT NULL, `sena` double NOT NULL, `icbf` double NOT NULL, `instecnicos` double NOT NULL, `esap` double NOT NULL, `arp` double NOT NULL, `cc` varchar(2) NOT NULL, `id` double NOT NULL AUTO_INCREMENT, `tipopago` varchar(2) NOT NULL, `detalle` varchar(100) NOT NULL, `idfuncionario` varchar(10) NOT NULL, `fuente` varchar(10) NOT NULL, `indicador_producto` varchar(50) NOT NULL, `bpin` varchar(50) NOT NULL, `seccion_presupuestal` varchar(10) NOT NULL, `vinculacion` varchar(1) NOT NULL, `ptto_salario` varchar(1) NOT NULL, `ptto_pago` varchar(1) NOT NULL, `ptto_para` varchar(1) NOT NULL, `meta` varchar(200) NOT NULL, PRIMARY KEY (`id`) )",
        "CREATE TABLE `hum_contratos_ptto_pagos` ( `id` int(11) NOT NULL AUTO_INCREMENT, `contrato_id` int(11) NOT NULL, `seccion` varchar(10) NOT NULL, `centro` varchar(10) NOT NULL, `porcentaje` double NOT NULL, `estado` varchar(1) NOT NULL DEFAULT 'S', PRIMARY KEY (`id`) )",
        "CREATE TABLE `humparametrosliquida` ( `id` int(11) NOT NULL AUTO_INCREMENT, `sueldo` varchar(4) NOT NULL, `cajacompensacion` varchar(4) NOT NULL, `icbf` varchar(4) NOT NULL, `sena` varchar(4) NOT NULL, `iti` varchar(4) NOT NULL, `esap` varchar(4) NOT NULL, `arp` varchar(4) NOT NULL, `salud_empleador` varchar(4) NOT NULL, `pension_empleador` varchar(4) NOT NULL, PRIMARY KEY (`id`) )",
        "CREATE TABLE `ccpethumvariables` ( `codigo` varchar(4) NOT NULL, `nombre` varchar(200) NOT NULL, `funcionamiento` varchar(4) NOT NULL, `funtemporal` varchar(4) NOT NULL, `inversion` varchar(4) NOT NULL, `invtemporal` varchar(4) NOT NULL, `gastoscomerc` varchar(4) NOT NULL, `gastoscomerctemporal` varchar(4) NOT NULL, PRIMARY KEY (`codigo`) )",
        "CREATE TABLE `humparafiscalesccpet_det` ( `id_det` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(4) NOT NULL, `funcionamiento` varchar(5) NOT NULL, `funcionamientotemp` varchar(5) NOT NULL, `inversion` varchar(5) NOT NULL, `inversiontemp` varchar(5) NOT NULL, `gastoscomerc` varchar(5) NOT NULL, `gastoscomerctemp` varchar(5) NOT NULL, `sector` varchar(8) NOT NULL, PRIMARY KEY (`id_det`) )",
        "CREATE TABLE `ccpetcuentas_concepto_contable` ( `id` int(11) NOT NULL AUTO_INCREMENT, `cuenta_p` varchar(50) NOT NULL, `concepto_cont` varchar(4) NOT NULL, `concepto_nom` varchar(4) NOT NULL, `tipo` varchar(3) NOT NULL, `estado` enum('S','N') NOT NULL, PRIMARY KEY (`id`) )",
        "CREATE TABLE `terceros` ( `id_tercero` int(11) NOT NULL AUTO_INCREMENT, `cedulanit` varchar(30) NOT NULL, `razonsocial` varchar(200) NOT NULL, `nombre1` varchar(50) NOT NULL, `nombre2` varchar(50) NOT NULL, `apellido1` varchar(50) NOT NULL, `apellido2` varchar(50) NOT NULL, PRIMARY KEY (`id_tercero`), `persona` int(11) NOT NULL DEFAULT 2 )",
        "CREATE TABLE `ccpetcdp_proyecto_aux` ( `idcdp` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` smallint(6) NOT NULL, `id` int(11) NOT NULL, `idAux` int(11) NOT NULL, `documento` varchar(30) NOT NULL, `codFuncionario` int(11) NOT NULL, `nomFuncionario` varchar(200) NOT NULL, `tipoPago` varchar(10) NOT NULL, `valor` double NOT NULL, `seccionPresu` varchar(4) NOT NULL, `nombreSeccionP` varchar(100) NOT NULL, `centroCosto` varchar(4) NOT NULL, `cuentaPresu` varchar(30) NOT NULL, `NombreCuentaP` varchar(100) NOT NULL, `proyecto` varchar(100) NOT NULL, `nombreProyecto` varchar(200) NOT NULL, `programatico` varchar(20) NOT NULL, `nombreProgramatico` varchar(200) NOT NULL, `fuente` varchar(20) NOT NULL, `tipoGasto` varchar(10) NOT NULL, `meta` varchar(200) NOT NULL, PRIMARY KEY (`idcdp`) )",
    ];

    private function payrollDatabase(): void
    {
        $this->cdpDatabase();
        foreach (self::PAYROLL_TABLES as $create) {
            $this->db->statement($create);
        }
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'S', 'depto' => '50', 'mnpio' => '223']);
        $this->seed('ccpet_funciones', ['id' => 4, 'nombre' => 'Cdp']);
        $this->seed('pptoseccion_presupuestal', ['id_seccion_presupuestal' => '16', 'id_unidad_ejecutora' => '01', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S', 'aesgpriet' => '', 'vigencia' => 2026]);
        foreach ([self::SOURCE => 'Libre destinación', self::OTHER_SOURCE => 'Propósito general'] as $code => $name) {
            $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => $code, 'nombre' => $name, 'version' => '1', 'concuipocpc' => '']);
        }
        foreach ([self::SALARY_ACCOUNT => 'Sueldo básico', self::BONUS_ACCOUNT => 'Prima de servicio', self::HEALTH_ACCOUNT => 'Aportes a salud', self::INVESTMENT_ACCOUNT => 'Sueldo de inversión'] as $code => $name) {
            $this->seed('cuentasccpet', ['codigo' => $code, 'nombre' => $name, 'padre' => '', 'nivel' => 9, 'version' => 1, 'tipo' => 'C', 'municipio' => 1, 'departamento' => 1]);
        }
        $this->seed('humparametrosliquida', ['sueldo' => '01', 'cajacompensacion' => '28', 'icbf' => '30', 'sena' => '31', 'iti' => '33', 'esap' => '32', 'arp' => '29', 'salud_empleador' => '26', 'pension_empleador' => '25']);
        foreach (['01' => 'SUELDO', '06' => 'PRIMA DE SERVICIO', '40' => 'VACACIONES'] as $code => $name) {
            $this->seed('ccpethumvariables', ['codigo' => $code, 'nombre' => $name, 'funcionamiento' => $code === '40' ? '' : $code, 'funtemporal' => '', 'inversion' => $code, 'invtemporal' => '', 'gastoscomerc' => '', 'gastoscomerctemporal' => '']);
        }
        $this->seed('humparafiscalesccpet_det', ['codigo' => '26', 'funcionamiento' => '26', 'funcionamientotemp' => '26', 'inversion' => '26', 'inversiontemp' => '26', 'gastoscomerc' => '', 'gastoscomerctemp' => '', 'sector' => 'N/A']);
        // La primera, sin concepto, es la que el legacy tomaba cuando faltaba parametrizar.
        foreach ([['2.1.1.99', '', 'F'], [self::SALARY_ACCOUNT, '01', 'F'], ['2.1.1.98', '01', 'F'], [self::BONUS_ACCOUNT, '06', 'F'], [self::HEALTH_ACCOUNT, '26', 'F'], [self::INVESTMENT_ACCOUNT, '01', 'IN']] as [$account, $concept, $type]) {
            $this->seed('ccpetcuentas_concepto_contable', ['cuenta_p' => $account, 'concepto_cont' => $concept, 'concepto_nom' => $concept, 'tipo' => $type, 'estado' => 'S']);
        }
        $this->seed('terceros', ['cedulanit' => '10', 'razonsocial' => '', 'nombre1' => 'ANA', 'nombre2' => '', 'apellido1' => 'RUIZ', 'apellido2' => 'PAZ']);
        $this->seed('terceros', ['cedulanit' => '20', 'razonsocial' => 'LUIS DIAZ', 'nombre1' => '', 'nombre2' => '', 'apellido1' => '', 'apellido2' => '']);
    }

    /**
     * @param  array<string, int|float|string>  $values
     */
    private function seedPayrollRequest(array $values = [], string $payrollState = 'S'): void
    {
        $request = ['id' => 7, 'consecutivo' => 103, 'vigencia' => '2026', 'descripcion' => 'Nómina de diciembre', 'total' => 1000, 'estado' => 'S', 'id_nom' => 668, 'fecha' => '2026-12-07', ...$values];
        $this->seed('ccpet_solicitudnomina_cdp_cab', $request);
        $this->seed('humnomina', ['id_nom' => $request['id_nom'], 'vigencia' => $request['vigencia'], 'estado' => $payrollState]);
        $this->seed('hum_nom_cdp_rp', ['nomina' => $request['id_nom'], 'cdp' => 0, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => $request['vigencia'], 'estado' => 'S', 'solicitud' => $request['consecutivo']]);
    }

    /**
     * Un pago de la nómina 668: el sueldo de 1000 del contrato 5, de funcionamiento.
     *
     * @param  array<string, int|float|string>  $values
     */
    private function seedPayment(array $values = []): void
    {
        $this->seed('humnomina_det', [
            'id_nom' => 668, 'cedulanit' => '10', 'devendias' => 1000, 'totaldev' => 0, 'saludemp' => 0, 'pensionemp' => 0, 'cajacf' => 0, 'sena' => 0,
            'icbf' => 0, 'instecnicos' => 0, 'esap' => 0, 'arp' => 0, 'cc' => '01', 'tipopago' => '01', 'detalle' => 'SUELDO', 'idfuncionario' => '5',
            'fuente' => '', 'indicador_producto' => '', 'bpin' => '', 'seccion_presupuestal' => '16', 'vinculacion' => 'P', 'ptto_salario' => 'F',
            'ptto_pago' => 'F', 'ptto_para' => 'F', 'meta' => '', ...$values,
        ]);
    }

    private function seedOperatingBudget(string $account, string $source, float $value, string $section = '16'): void
    {
        $this->seed('ccpetinicialgastosfun', [
            'cuenta' => $account, 'fuente' => $source, 'seccion_presupuestal' => $section, 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'vigencia' => '2026', 'producto_servicio' => '', 'valor' => $value, 'finalizar' => 'S',
        ]);
    }

    private function seedInvestmentBudget(string $source, float $value): void
    {
        $this->db->table('ccpproyectospresupuesto')->insertOrIgnore(['id' => 345, 'idunidadej' => '16', 'codigo' => self::PROJECT, 'vigencia' => 2026, 'nombre' => 'Promoción cultural', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);
        $this->seed('ccpproyectospresupuesto_presupuesto', [
            'codproyecto' => 345, 'id_fuente' => $source, 'medio_pago' => 'CSF', 'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '',
            'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '', 'valorcsf' => $value,
            'valorssf' => 0, 'estado' => 'S', 'indicador_producto' => self::PROGRAM, 'metas' => '', 'politicas_publicas' => '', 'vigencia_gasto' => '1', 'detalle_sectorial' => '',
        ]);
    }
}
