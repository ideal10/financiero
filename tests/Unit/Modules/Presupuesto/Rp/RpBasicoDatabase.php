<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Tests\Unit\Modules\Presupuesto\Cdp\CdpBasicoDatabase;

/**
 * The CDP throwaway database plus the tables the RP básico screen reads and
 * writes (bank accounts, contract registrations, obligations, payroll, third
 * parties and travel-allowance legalizations), with the columns of
 * production (taken from a tenant copy, keys left out), and helpers to seed
 * an RP's CDP.
 */
trait RpBasicoDatabase
{
    use CdpBasicoDatabase;

    private const array RP_TABLES = [
        'ccpetrp_banco' => "CREATE TABLE `ccpetrp_banco` ( `id` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` varchar(45) NOT NULL, `banco` varchar(45) NOT NULL, `estado` enum('S','N') NOT NULL, PRIMARY KEY (`id`) )",
        'ccp_registro_contrato' => "CREATE TABLE `ccp_registro_contrato` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` int(11) NOT NULL, `contrato` varchar(100) NOT NULL, `fecha` date NOT NULL, `vigencia` varchar(5) NOT NULL, `cdp` smallint(6) NOT NULL, `tercero` varchar(50) NOT NULL, `id_paa` int(11) NOT NULL, `cod_paa` int(11) NOT NULL, `modalidad` varchar(50) NOT NULL, `tipo_contrato` int(11) NOT NULL, `valor` double NOT NULL, `plazo` varchar(20) NOT NULL, `plazo_dias` int(11) NOT NULL, `garantias` enum('N','S') NOT NULL, `anexo` text NOT NULL, `objeto` varchar(800) NOT NULL, `estado` enum('S','N','A') NOT NULL, `forma_pago` text NOT NULL, `cuenta_banco` varchar(20) NOT NULL, `fecha_inicio` date DEFAULT NULL, `fecha_terminacion` date DEFAULT NULL, `secop_codigo` varchar(100) DEFAULT NULL, `secop_url` varchar(255) DEFAULT NULL, `es_adicion` tinyint(1) NOT NULL DEFAULT 0, `tipo_documento` int(11) NOT NULL DEFAULT 0, `supervisor` int(11) NOT NULL DEFAULT 0, `ingresa_almacen` char(1) NOT NULL DEFAULT 'N', `tipo_contrato_gobernacion` int(11) NOT NULL DEFAULT 1, `tipo_secop` int(11) NOT NULL DEFAULT 4, `cesion_contrato` varchar(50) NOT NULL, `es_reserva` tinyint(1) NOT NULL DEFAULT 0, PRIMARY KEY (`id`) )",
        'tesoordenpago' => "CREATE TABLE `tesoordenpago` ( `id_orden` float NOT NULL AUTO_INCREMENT, `id_comp` float NOT NULL, `fecha` date NOT NULL, `vigencia` varchar(4) NOT NULL, `id_rp` int(11) NOT NULL, `cc` varchar(4) NOT NULL, `tercero` varchar(30) NOT NULL, `conceptorden` varchar(300) NOT NULL, `valorrp` double NOT NULL, `saldo` double NOT NULL, `valorpagar` double NOT NULL, `cuentapagar` varchar(30) NOT NULL, `valorretenciones` double NOT NULL, `estado` varchar(1) NOT NULL, `base` double NOT NULL, `iva` double NOT NULL, `anticipo` varchar(1) NOT NULL, `tipo_mov` varchar(3) NOT NULL DEFAULT '', `user` varchar(100) DEFAULT NULL, `medio_pago` int(1) NOT NULL, PRIMARY KEY (`id_orden`,`tipo_mov`) )",
        'tesoordenpago_det' => "CREATE TABLE `tesoordenpago_det` ( `id_det` float NOT NULL AUTO_INCREMENT, `id_orden` float NOT NULL, `cuentap` varchar(40) NOT NULL, `cc` varchar(4) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `tipo_mov` varchar(3) DEFAULT NULL, `vigencia` varchar(4) DEFAULT NULL, `fuente` varchar(100) DEFAULT NULL, `productoservicio` varchar(50) NOT NULL, `indicador_producto` varchar(50) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `codigo_vigenciag` varchar(50) NOT NULL, `codigo_politicap` varchar(50) NOT NULL, `bpim` varchar(50) NOT NULL, `seccion_presupuestal` varchar(3) NOT NULL, `tipo_gasto` varchar(15) NOT NULL, `divipola` varchar(30) NOT NULL, `chip` varchar(30) NOT NULL, `area` varchar(10) DEFAULT NULL, `detalle_sectorial` varchar(30) NOT NULL DEFAULT '', `meta` varchar(200) NOT NULL, PRIMARY KEY (`id_det`) )",
        'humnom_presupuestal' => "CREATE TABLE `humnom_presupuestal` ( `id_nom` int(11) NOT NULL, `cuenta` varchar(30) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `fuente` varchar(10) DEFAULT NULL, `proyecto` varchar(10) DEFAULT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `id` double NOT NULL AUTO_INCREMENT, `producto` varchar(10) NOT NULL, `indicador` varchar(11) NOT NULL, `bpin` varchar(30) NOT NULL, `tipo_gasto` varchar(3) NOT NULL, `seccion_presupuestal` varchar(4) NOT NULL, `vigencia_gasto` varchar(1) NOT NULL, `divipola` varchar(1) NOT NULL, `chip` varchar(1) NOT NULL, PRIMARY KEY (`id`) )",
        'terceros' => "CREATE TABLE `terceros` ( `id_tercero` int(11) NOT NULL AUTO_INCREMENT, `nombre1` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci NOT NULL, `nombre2` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci NOT NULL, `apellido1` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci NOT NULL, `apellido2` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci NOT NULL, `razonsocial` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci NOT NULL, `direccion` varchar(100) NOT NULL, `telefono` varchar(50) NOT NULL, `celular` varchar(50) NOT NULL, `email` varchar(80) NOT NULL, `web` varchar(80) NOT NULL, `tipodoc` int(11) NOT NULL, `cedulanit` varchar(50) NOT NULL, `codver` varchar(1) NOT NULL, `depto` varchar(10) NOT NULL, `mnpio` varchar(10) NOT NULL, `persona` int(11) NOT NULL, `regimen` int(11) NOT NULL, `contribuyente` varchar(1) NOT NULL, `proveedor` varchar(1) NOT NULL, `empleado` varchar(1) NOT NULL, `estado` varchar(1) NOT NULL, PRIMARY KEY (`id_tercero`) )",
        'teso_cuentas_terceros' => "CREATE TABLE `teso_cuentas_terceros` ( `id` int(11) NOT NULL AUTO_INCREMENT, `id_tercero` int(11) NOT NULL, `tipo_cuenta` varchar(9) NOT NULL, `codigo_banco` varchar(3) NOT NULL, `numero_cuenta` varchar(20) NOT NULL, PRIMARY KEY (`id`) )",
        'hum_bancosfun' => "CREATE TABLE `hum_bancosfun` ( `codigo` varchar(2) NOT NULL, `nombre` varchar(100) NOT NULL, `cuentanacional` varchar(2) NOT NULL, `estado` varchar(2) NOT NULL )",
        'tesoordenpago_comision' => "CREATE TABLE `tesoordenpago_comision` ( `id` int(11) NOT NULL AUTO_INCREMENT, `orden_id` int(11) NOT NULL, `comision` varchar(1) NOT NULL DEFAULT 'S', PRIMARY KEY (`id`) )",
        'teso_legalizacion' => "CREATE TABLE `teso_legalizacion` ( `id` int(11) NOT NULL AUTO_INCREMENT, `consecutivo` int(11) NOT NULL, `fecha` date NOT NULL, `cod_obligacion` int(11) NOT NULL, `valor_obligacion` float NOT NULL, `valor_legalizacion` float NOT NULL, `detalle` text NOT NULL, `estado` char(1) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetdc' => "CREATE TABLE `ccpetdc` ( `id` int(5) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` smallint(6) NOT NULL, `estado` varchar(1) NOT NULL, `fecha` date NOT NULL, `tercero` varchar(30) NOT NULL, `valor` double NOT NULL, `saldo` double NOT NULL, `contrato` varchar(10) NOT NULL, `idcdp` varchar(4) NOT NULL, `tipo_mov` varchar(3) NOT NULL, `detalle` varchar(400) NOT NULL, `editable` int(1) NOT NULL, PRIMARY KEY (`id`,`tipo_mov`,`consvigencia`) )",
        'teso_devolucion_comision' => "CREATE TABLE `teso_devolucion_comision` ( `id` int(11) NOT NULL AUTO_INCREMENT, `fecha` date NOT NULL, `cod_obligacion` int(11) NOT NULL, `valor_obligacion` float NOT NULL, `valor_devolucion` float NOT NULL, `cuenta_bancaria` varchar(20) NOT NULL, `cuenta_contable` varchar(20) NOT NULL, `detalle` text NOT NULL, `estado` char(1) NOT NULL, PRIMARY KEY (`id`) )",
    ];

    private function rpDatabase(): void
    {
        $this->cdpDatabase();
        foreach (self::RP_TABLES as $create) {
            $this->db->statement($create);
        }
    }

    /**
     * A third party with one bank account.
     */
    private function seedThirdParty(string $document, string $name, string $account = '', int $id = 1): void
    {
        $this->seed('terceros', [
            'id_tercero' => $id, 'nombre1' => '', 'nombre2' => '', 'apellido1' => '', 'apellido2' => '', 'razonsocial' => $name,
            'cedulanit' => $document, 'estado' => 'S',
        ]);
        if ($account !== '') {
            $this->seed('hum_bancosfun', ['codigo' => '07', 'nombre' => 'BANCOLOMBIA', 'cuentanacional' => '', 'estado' => 'S']);
            $this->seed('teso_cuentas_terceros', ['id_tercero' => $id, 'tipo_cuenta' => 'Ahorros', 'codigo_banco' => '07', 'numero_cuenta' => $account]);
        }
    }

    /**
     * An obligation (`tesoordenpago`) of an RP with one detail line, its
     * account given as an RP line's `cuenta`.
     *
     * @param  array<string, int|float|string|null>  $detail
     */
    private function seedObligation(int $id, int $rp, string $movementType, string $state, float $value, array $detail = [], string $date = '2026-04-01'): void
    {
        $this->db->table('tesoordenpago')->insert([
            'id_orden' => $id, 'id_comp' => 0, 'fecha' => $date, 'vigencia' => '2026', 'id_rp' => $rp, 'cc' => '', 'tercero' => '',
            'conceptorden' => '', 'valorrp' => 0, 'saldo' => 0, 'valorpagar' => $value, 'cuentapagar' => '', 'valorretenciones' => 0,
            'estado' => $state, 'tipo_mov' => $movementType,
        ]);
        if ($detail !== []) {
            if (isset($detail['cuenta'])) {
                $detail['cuentap'] = $detail['cuenta'];
                unset($detail['cuenta']);
            }
            $this->db->table('tesoordenpago_det')->insert([
                'id_orden' => $id, 'cuentap' => '', 'cc' => '', 'valor' => $value, 'estado' => 'S', 'tipo_mov' => '201', 'vigencia' => '2026',
                'fuente' => '', 'productoservicio' => '', 'indicador_producto' => '', 'medio_pago' => 'CSF', 'codigo_vigenciag' => '1',
                'codigo_politicap' => '', 'bpim' => '', 'seccion_presupuestal' => '16', 'tipo_gasto' => '', 'divipola' => '', 'chip' => '',
                'detalle_sectorial' => '', 'meta' => '', ...$detail, 'valor' => $value,
            ]);
        }
    }
}
