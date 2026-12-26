<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables the CDP básico, CDP, CDP search and
 * CDP-from-request screens read and write, with the columns of production
 * (taken from a tenant copy, keys left out), and helpers to seed them.
 */
trait CdpBasicoDatabase
{
    use ThrowawayDatabase;

    private const array TABLES = [
        'ccpetcdp' => "CREATE TABLE `ccpetcdp` ( `id_cdp` int(11) NOT NULL AUTO_INCREMENT, `vigencia` smallint(6) NOT NULL, `consvigencia` smallint(6) NOT NULL, `fecha` date NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `solicita` varchar(200) NOT NULL, `objeto` varchar(800) NOT NULL, `saldo` double NOT NULL, `tipo_mov` varchar(3) NOT NULL, `user` varchar(50) NOT NULL, PRIMARY KEY (`id_cdp`,`vigencia`,`consvigencia`,`tipo_mov`) )",
        'ccpetcdp_detalle' => "CREATE TABLE `ccpetcdp_detalle` ( `id_cdpdetalle` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` smallint(6) NOT NULL, `cuenta` varchar(30) NOT NULL, `productoservicio` varchar(30) NOT NULL, `fuente` varchar(30) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `saldo` double NOT NULL, `saldo_liberado` double NOT NULL, `tipo_mov` varchar(3) NOT NULL, `indicador_producto` varchar(30) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `proyecto` varchar(30) DEFAULT NULL, `codigo_vigenciag` varchar(50) NOT NULL, `codigo_politicap` varchar(50) NOT NULL, `bpim` varchar(50) NOT NULL, `seccion_presupuestal` varchar(3) NOT NULL, `tipo_gasto` varchar(15) NOT NULL, `divipola` varchar(30) NOT NULL, `chip` varchar(30) NOT NULL, `area` varchar(10) DEFAULT NULL, `detalle_sectorial` varchar(30) NOT NULL DEFAULT '', `meta` varchar(200) NOT NULL, PRIMARY KEY (`id_cdpdetalle`) )",
        'ccpetrp' => "CREATE TABLE `ccpetrp` ( `vigencia` varchar(4) NOT NULL, `consvigencia` smallint(6) NOT NULL, `idcdp` smallint(6) NOT NULL, `estado` varchar(1) NOT NULL, `fecha` date NOT NULL, `tercero` varchar(30) NOT NULL, `valor` double NOT NULL, `saldo` double NOT NULL, `contrato` varchar(10) NOT NULL, `vigenciacdp` varchar(4) NOT NULL, `tipo_mov` varchar(3) NOT NULL, `detalle` varchar(400) NOT NULL, `user` varchar(50) NOT NULL, `supervisor` varchar(50) NOT NULL, PRIMARY KEY (`vigencia`,`consvigencia`,`tipo_mov`) )",
        'ccpetrp_detalle' => "CREATE TABLE `ccpetrp_detalle` ( `id_cdpdetalle` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` smallint(6) NOT NULL, `cuenta` varchar(30) NOT NULL, `productoservicio` varchar(50) NOT NULL, `fuente` varchar(30) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `saldo` double NOT NULL, `saldo_liberado` double NOT NULL, `tipo_mov` varchar(3) NOT NULL, `indicador_producto` varchar(30) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `proyecto` varchar(30) DEFAULT NULL, `codigo_vigenciag` varchar(50) NOT NULL, `codigo_politicap` varchar(50) NOT NULL, `bpim` varchar(50) NOT NULL, `seccion_presupuestal` varchar(3) NOT NULL, `tipo_gasto` varchar(15) NOT NULL, `divipola` varchar(30) NOT NULL, `chip` varchar(30) NOT NULL, `area` varchar(10) DEFAULT NULL, `detalle_sectorial` varchar(30) NOT NULL DEFAULT '', `meta` varchar(200) NOT NULL, PRIMARY KEY (`id_cdpdetalle`) )",
        'ccpetinicialgastosfun' => "CREATE TABLE `ccpetinicialgastosfun` ( `id` int(11) NOT NULL AUTO_INCREMENT, `cuenta` varchar(45) NOT NULL, `fuente` varchar(45) NOT NULL, `seccion_presupuestal` varchar(45) NOT NULL, `vigencia_gasto` varchar(45) NOT NULL, `medio_pago` varchar(45) NOT NULL, `vigencia` varchar(4) NOT NULL, `producto_servicio` varchar(45) NOT NULL, `valor` double NOT NULL, `finalizar` enum('N','S','F') NOT NULL, `area` varchar(10) DEFAULT NULL, PRIMARY KEY (`id`) )",
        'ccpproyectospresupuesto' => "CREATE TABLE `ccpproyectospresupuesto` ( `id` int(11) NOT NULL AUTO_INCREMENT, `idunidadej` varchar(2) NOT NULL, `codigo` varchar(50) NOT NULL, `vigencia` int(11) NOT NULL, `nombre` varchar(200) NOT NULL, `descripcion` varchar(500) NOT NULL, `valortotal` double NOT NULL, `aprobado` enum('N','S') NOT NULL, `estado` enum('S','N') NOT NULL, PRIMARY KEY (`id`) )",
        'ccpproyectospresupuesto_presupuesto' => "CREATE TABLE `ccpproyectospresupuesto_presupuesto` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codproyecto` int(11) NOT NULL, `id_fuente` varchar(20) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `rubro` varchar(100) NOT NULL, `clasificacion` int(11) NOT NULL, `seccion` varchar(30) NOT NULL, `divicion` varchar(30) NOT NULL, `grupo` varchar(30) NOT NULL, `clase` varchar(30) NOT NULL, `subclase` varchar(30) NOT NULL, `subproducto` varchar(30) NOT NULL, `identidad` int(11) NOT NULL, `nitentidad` varchar(15) NOT NULL, `codigocuin` varchar(20) NOT NULL, `valorcsf` double NOT NULL, `valorssf` double NOT NULL, `estado` enum('S','N') NOT NULL, `indicador_producto` varchar(11) NOT NULL, `metas` varchar(20) NOT NULL, `politicas_publicas` varchar(12) NOT NULL, `vigencia_gasto` varchar(5) NOT NULL, `detalle_sectorial` varchar(25) NOT NULL, `area` varchar(10) DEFAULT NULL, `sectorial_gasto` varchar(25) NOT NULL DEFAULT '0', PRIMARY KEY (`id`) )",
        'ccpproyectospresupuesto_productos' => "CREATE TABLE `ccpproyectospresupuesto_productos` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codproyecto` int(11) NOT NULL, `sector` varchar(3) NOT NULL, `programa` varchar(5) NOT NULL, `subprograma` varchar(5) NOT NULL, `producto` varchar(10) NOT NULL, `indicador` varchar(11) NOT NULL, `estado` enum('S','N') NOT NULL, `valortotal` double NOT NULL, PRIMARY KEY (`id`) )",
        'ccpet_adiciones' => "CREATE TABLE `ccpet_adiciones` ( `id_adicion` int(11) NOT NULL AUTO_INCREMENT, `id_acuerdo` int(11) NOT NULL, `fecha` date NOT NULL, `vigencia` varchar(4) NOT NULL, `tipo_cuenta` varchar(15) NOT NULL, `tipo_gasto` varchar(15) NOT NULL, `seccion_presupuestal` varchar(3) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `codigo_vigenciag` varchar(10) NOT NULL, `bpim` varchar(20) NOT NULL, `programatico` varchar(30) NOT NULL, `cuenta` varchar(50) NOT NULL, `fuente` varchar(30) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `origen` varchar(2) NOT NULL, `clasificador` varchar(20) NOT NULL, `area` varchar(10) DEFAULT NULL, `meta` varchar(200) NOT NULL, PRIMARY KEY (`id_adicion`) )",
        'ccpet_reducciones' => "CREATE TABLE `ccpet_reducciones` ( `id_adicion` int(11) NOT NULL AUTO_INCREMENT, `id_acuerdo` int(11) NOT NULL, `fecha` date NOT NULL, `vigencia` varchar(4) NOT NULL, `tipo_cuenta` varchar(15) NOT NULL, `tipo_gasto` varchar(15) NOT NULL, `seccion_presupuestal` varchar(3) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `codigo_vigenciag` varchar(10) NOT NULL, `bpim` varchar(20) NOT NULL, `programatico` varchar(30) NOT NULL, `cuenta` varchar(50) NOT NULL, `fuente` varchar(30) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `area` varchar(10) DEFAULT NULL, `producto_servicio` varchar(10) DEFAULT NULL, `meta` varchar(200) NOT NULL, PRIMARY KEY (`id_adicion`) )",
        'ccpet_traslados' => "CREATE TABLE `ccpet_traslados` ( `id_traslado` int(11) NOT NULL AUTO_INCREMENT, `id_acuerdo` int(11) NOT NULL, `fecha` date NOT NULL, `vigencia` varchar(4) NOT NULL, `tipo` varchar(15) NOT NULL, `tipo_gasto` varchar(15) NOT NULL, `seccion_presupuestal` varchar(3) NOT NULL, `medio_pago` enum('CSF','SSF') NOT NULL, `codigo_vigenciag` varchar(10) NOT NULL, `bpim` varchar(20) NOT NULL, `programatico` varchar(30) NOT NULL, `cuenta` varchar(50) NOT NULL, `fuente` varchar(30) NOT NULL, `valor` double NOT NULL, `estado` varchar(1) NOT NULL, `area` varchar(10) DEFAULT NULL, `producto_servicio` varchar(10) DEFAULT NULL, `meta` varchar(200) NOT NULL, PRIMARY KEY (`id_traslado`) )",
        'ccpet_auditoria' => "CREATE TABLE `ccpet_auditoria` ( `id` int(11) NOT NULL AUTO_INCREMENT, `ccpet_funciones_id` int(11) NOT NULL, `nombre` varchar(255) NOT NULL, `accion` text NOT NULL, `cedula` varchar(15) NOT NULL, `usuario` varchar(25) NOT NULL, `ip` varchar(30) NOT NULL, `fecha_hora` datetime DEFAULT current_timestamp(), `consecutivo` varchar(30) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpet_funciones' => "CREATE TABLE `ccpet_funciones` ( `id` int(11) NOT NULL AUTO_INCREMENT, `nombre` varchar(50) NOT NULL, PRIMARY KEY (`id`) )",
        'auditoria' => "CREATE TABLE `auditoria` ( `id` bigint(20) NOT NULL AUTO_INCREMENT, `modulo_id` int(11) NOT NULL, `opcion_id` int(11) NOT NULL, `usuario_id` int(11) NOT NULL, `accion` enum('crear','editar','anular','eliminar','reversar','reflejar','exportar') DEFAULT NULL, `ip` varchar(100) NOT NULL, `nombre_funcion` varchar(300) DEFAULT NULL, `fecha` datetime NOT NULL DEFAULT current_timestamp(), `consecutivo` text NOT NULL, `detalle` text NOT NULL, PRIMARY KEY (`id`) )",
        'ccpettipo_gasto' => "CREATE TABLE `ccpettipo_gasto` ( `id` int(11) NOT NULL AUTO_INCREMENT, `nombre` varchar(100) NOT NULL, `inicio_cuenta` varchar(10) NOT NULL, `estado` enum('S','N') NOT NULL, PRIMARY KEY (`id`) )",
        'pptoseccion_presupuestal' => "CREATE TABLE `pptoseccion_presupuestal` ( `id_seccion_presupuestal` varchar(2) NOT NULL, `id_unidad_ejecutora` varchar(2) NOT NULL, `nombre` varchar(50) NOT NULL, `estado` enum('S','N') NOT NULL, `aesgpriet` varchar(15) NOT NULL, `id` int(11) NOT NULL AUTO_INCREMENT, `vigencia` int(11) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpet_vigenciadelgasto' => "CREATE TABLE `ccpet_vigenciadelgasto` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(50) NOT NULL, `nombre` varchar(300) NOT NULL, `version` varchar(5) NOT NULL, PRIMARY KEY (`id`) )",
        'cuentasccpet' => "CREATE TABLE `cuentasccpet` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(100) NOT NULL, `nombre` varchar(600) NOT NULL, `padre` varchar(100) NOT NULL, `nivel` int(11) NOT NULL, `version` int(11) NOT NULL, `tipo` varchar(1) NOT NULL, `municipio` int(1) NOT NULL, `departamento` int(1) NOT NULL, `codigo_auxiliar` varchar(100) DEFAULT NULL, `nombre_auxiliar` varchar(100) DEFAULT NULL, `dependencia` varchar(3) DEFAULT NULL, `utilizadas` varchar(1) NOT NULL DEFAULT 'S', `cpc` tinyint(4) NOT NULL DEFAULT 0, PRIMARY KEY (`id`) )",
        'ccpet_fuentes_cuipo' => "CREATE TABLE `ccpet_fuentes_cuipo` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo_fuente` varchar(50) NOT NULL, `nombre` varchar(300) NOT NULL, `version` varchar(5) NOT NULL, `concuipocpc` varchar(10) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpet_divipolas' => "CREATE TABLE `ccpet_divipolas` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(30) NOT NULL, `nombre` varchar(100) NOT NULL, `version` varchar(10) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpet_chip' => "CREATE TABLE `ccpet_chip` ( `id` int(11) NOT NULL, `codigo` varchar(30) NOT NULL, `nombre` varchar(100) NOT NULL, `version` varchar(10) NOT NULL, `nit` varchar(20) NOT NULL, `departamento` varchar(100) NOT NULL, `municipio` varchar(100) NOT NULL, `direccion` varchar(200) NOT NULL, `codigopostal` varchar(10) NOT NULL, `telefono` varchar(30) NOT NULL, `fax` varchar(30) NOT NULL, `email` varchar(200) NOT NULL, `pweb` varchar(200) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetbienestransportables' => "CREATE TABLE `ccpetbienestransportables` ( `id` int(11) NOT NULL AUTO_INCREMENT, `grupo` varchar(30) NOT NULL, `padre` varchar(10) NOT NULL, `titulo` varchar(200) NOT NULL, `ud` varchar(10) NOT NULL, `ciiu` varchar(20) NOT NULL, `sistema_armonizado` varchar(50) NOT NULL, `cpc` varchar(15) NOT NULL, `version` int(2) NOT NULL, `concuipocpc` varchar(10) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetservicios' => "CREATE TABLE `ccpetservicios` ( `id` int(11) NOT NULL AUTO_INCREMENT, `grupo` varchar(30) NOT NULL, `padre` varchar(10) NOT NULL, `titulo` varchar(200) NOT NULL, `ciiu` varchar(20) NOT NULL, `cpc` varchar(15) NOT NULL, `version` int(2) NOT NULL, `concuipocpc` varchar(10) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetprogramarclasificadoresgastos' => "CREATE TABLE `ccpetprogramarclasificadoresgastos` ( `id` int(11) NOT NULL AUTO_INCREMENT, `cuenta` varchar(30) NOT NULL, `clasificadores` varchar(100) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetproductos' => "CREATE TABLE `ccpetproductos` ( `id` int(11) NOT NULL AUTO_INCREMENT, `cod_producto` varchar(10) NOT NULL, `producto` varchar(200) NOT NULL, `descripcion` varchar(500) NOT NULL, `medio_a_traves` varchar(100) NOT NULL, `codigo_indicador` varchar(11) NOT NULL, `indicador_producto` varchar(200) NOT NULL, `unidad_medida` varchar(30) NOT NULL, `indicador_principal` varchar(2) NOT NULL, `version` int(2) NOT NULL, `concuipom1` varchar(10) NOT NULL, `concuipom2` varchar(10) NOT NULL, PRIMARY KEY (`id`) )",
        'configbasica' => "CREATE TABLE `configbasica` ( `nit` varchar(30) NOT NULL DEFAULT '', `restriccion_fechas` varchar(2) NOT NULL DEFAULT 'S', `version` int(11) NOT NULL DEFAULT 1, `depto` varchar(10) NOT NULL DEFAULT '', `mnpio` varchar(10) NOT NULL DEFAULT '' )",
        'ccpetcdp_vigencias_futuras' => "CREATE TABLE `ccpetcdp_vigencias_futuras` ( `id` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` int(11) NOT NULL, `num_acuerdo` varchar(30) NOT NULL, `objeto` varchar(500) NOT NULL, PRIMARY KEY (`id`) )",
        'hum_nom_cdp_rp' => "CREATE TABLE `hum_nom_cdp_rp` ( `id` int(11) NOT NULL AUTO_INCREMENT, `nomina` int(11) NOT NULL, `cdp` int(11) NOT NULL, `rp` int(11) NOT NULL, `codaprobado` double NOT NULL, `vigencia` int(4) NOT NULL, `estado` varchar(2) NOT NULL, `solicitud` int(11) NOT NULL DEFAULT 0, PRIMARY KEY (`id`) )",
        'ccpet_solicitud_cdp' => "CREATE TABLE `ccpet_solicitud_cdp` ( `id` int(11) NOT NULL AUTO_INCREMENT, `id_solicitud_cdp` int(11) NOT NULL, `vigencia` varchar(4) NOT NULL, `consecutivo` int(11) NOT NULL, PRIMARY KEY (`id`) )",
        'plan_solicitud_cdp' => "CREATE TABLE `plan_solicitud_cdp` ( `id` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consecutivo` int(11) NOT NULL, `fecha_solicitud` date NOT NULL, `fecha_vencimiento` date NOT NULL, `id_area_solicitante` int(11) NOT NULL, `id_paa` int(11) NOT NULL, `certificado_paa_id` int(11) NOT NULL DEFAULT 0, `tipo_presupuesto` int(11) NOT NULL, `tipo_gasto` varchar(5) NOT NULL, `sector` varchar(2) NOT NULL, `tipo_contrato_o_acto` int(11) NOT NULL, `tipo_contrato` int(11) NOT NULL, `numero_acto` int(11) NOT NULL, `fecha_acto` date NOT NULL, `objeto` text NOT NULL, `estado` char(1) NOT NULL, `tipo_cdp` tinyint(1) NOT NULL, `numero_vigencia_futura` text NOT NULL, `objeto_vigencia_futura` text NOT NULL, `total_vigencia_futura` double NOT NULL, PRIMARY KEY (`id`) )",
        'inve_certificado_paa' => "CREATE TABLE `inve_certificado_paa` ( `id` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `codigo` int(11) NOT NULL, `codigo_paa` int(11) NOT NULL, `fecha` date NOT NULL, `descripcion` text NOT NULL, `valor_solicitado` double NOT NULL, `estado` char(1) NOT NULL, `paa_descripcion` varchar(800) DEFAULT NULL, `paa_modalidad` varchar(200) DEFAULT NULL, `paa_responsable` varchar(255) DEFAULT NULL, PRIMARY KEY (`id`) )",
        'plan_solicitud_cdp_det' => "CREATE TABLE `plan_solicitud_cdp_det` ( `id` int(11) NOT NULL AUTO_INCREMENT, `id_solicitud_cdp` int(11) NOT NULL, `tipo_presupuesto` int(11) NOT NULL, `dependencia` varchar(2) NOT NULL, `medio_pago` varchar(3) NOT NULL, `id_vig_gasto` int(11) NOT NULL, `cuenta` varchar(30) NOT NULL, `fuente` varchar(30) NOT NULL, `cpc` varchar(10) NOT NULL, `indicador` varchar(10) NOT NULL, `id_bpin` int(11) NOT NULL, `id_detalle_sectorial` varchar(10) NOT NULL, `id_politica_publica` int(11) NOT NULL, `valor` double NOT NULL, `id_sectorial_gasto` varchar(10) NOT NULL, `meta` varchar(200) NOT NULL, `certificado_id` int(11) NOT NULL DEFAULT 0, PRIMARY KEY (`id`) )",
        'planacareas' => "CREATE TABLE `planacareas` ( `codarea` int(11) NOT NULL AUTO_INCREMENT, `nombrearea` varchar(100) NOT NULL, `codpadrearea` int(11) NOT NULL, `estado` varchar(2) NOT NULL, PRIMARY KEY (`codarea`) )",
        'ccpetsectores' => "CREATE TABLE `ccpetsectores` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(3) NOT NULL, `nombre` varchar(200) NOT NULL, `aplicacion` varchar(30) NOT NULL, `version` int(2) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetprogramas' => "CREATE TABLE `ccpetprogramas` ( `id` int(11) NOT NULL AUTO_INCREMENT, `codigo` varchar(5) NOT NULL, `nombre` varchar(200) NOT NULL, `codigo_subprograma` varchar(5) NOT NULL, `nombre_subprograma` varchar(200) NOT NULL, `aplicacion` varchar(30) NOT NULL, `version` int(2) NOT NULL, PRIMARY KEY (`id`) )",
        'ccpetcdp_vigencias_futuras_det' => "CREATE TABLE `ccpetcdp_vigencias_futuras_det` ( `id` int(11) NOT NULL AUTO_INCREMENT, `idccpetcdp_vigencia_futura` int(11) NOT NULL, `vigencia` varchar(4) NOT NULL, `sector` varchar(100) NOT NULL, `fuente` varchar(100) NOT NULL, `proyecto` varchar(500) NOT NULL, `valor` double(20,2) NOT NULL, PRIMARY KEY (`id`) )",
    ];

    private Connection $db;

    private function cdpDatabase(): void
    {
        $con = $this->throwawayDatabase();
        foreach (self::TABLES as $create) {
            $con->query($create);
        }
        $this->db = $this->throwawayConnection();
    }

    /**
     * @param  array<string, int|float|string|null>  $row
     */
    private function seed(string $table, array $row): void
    {
        $this->db->table($table)->insert($row);
    }

    /**
     * A `ccpetcdp_detalle` row with the given values over empty ones.
     *
     * @param  array<string, int|float|string|null>  $values
     */
    private function seedCdpLine(array $values): void
    {
        $this->seed('ccpetcdp_detalle', [
            'vigencia' => '2026', 'consvigencia' => 1, 'cuenta' => '', 'productoservicio' => '', 'fuente' => '', 'valor' => 0,
            'estado' => 'S', 'saldo' => 0, 'saldo_liberado' => 0, 'tipo_mov' => '201', 'indicador_producto' => '', 'medio_pago' => 'CSF',
            'codigo_vigenciag' => '1', 'codigo_politicap' => '', 'bpim' => '', 'seccion_presupuestal' => '16', 'tipo_gasto' => '',
            'divipola' => '', 'chip' => '', 'detalle_sectorial' => '', 'meta' => '', ...$values,
        ]);
    }

    /**
     * A `ccpetcdp` header with the given values over defaults.
     *
     * @param  array<string, int|float|string|null>  $values
     */
    private function seedCdpHeader(array $values): void
    {
        $this->seed('ccpetcdp', [
            'vigencia' => 2026, 'consvigencia' => 1, 'fecha' => '2026-03-01', 'valor' => 0, 'estado' => 'S', 'solicita' => '',
            'objeto' => '', 'saldo' => 0, 'tipo_mov' => '201', 'user' => 'tester', ...$values,
        ]);
    }

    /**
     * An RP (header and one line) of a CDP.
     *
     * @param  array<string, int|float|string|null>  $line
     */
    private function seedRp(int $number, int $cdp, string $movementType, string $date, float $value, array $line = []): void
    {
        $this->seed('ccpetrp', [
            'vigencia' => '2026', 'consvigencia' => $number, 'idcdp' => $cdp, 'estado' => 'S', 'fecha' => $date, 'tercero' => '',
            'valor' => $value, 'saldo' => $value, 'contrato' => '', 'vigenciacdp' => '2026', 'tipo_mov' => $movementType,
            'detalle' => '', 'user' => '', 'supervisor' => '',
        ]);
        $this->seed('ccpetrp_detalle', [
            'vigencia' => '2026', 'consvigencia' => $number, 'cuenta' => '', 'productoservicio' => '', 'fuente' => '', 'valor' => $value,
            'estado' => 'S', 'saldo' => $value, 'saldo_liberado' => 0, 'tipo_mov' => $movementType, 'indicador_producto' => '',
            'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'codigo_politicap' => '', 'bpim' => '', 'seccion_presupuestal' => '16',
            'tipo_gasto' => '', 'divipola' => '', 'chip' => '', 'detalle_sectorial' => '', 'meta' => '', ...$line,
        ]);
    }

    /**
     * A budget modification row (ccpet_adiciones, ccpet_reducciones, ccpet_traslados).
     *
     * @param  array<string, int|float|string|null>  $values
     */
    private function seedModification(string $table, array $values): void
    {
        $row = [
            'id_acuerdo' => 1, 'fecha' => '2026-02-01', 'vigencia' => '2026', 'tipo_gasto' => '', 'seccion_presupuestal' => '16',
            'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'bpim' => '', 'programatico' => '', 'cuenta' => '', 'fuente' => '',
            'valor' => 0, 'estado' => 'S', 'meta' => '',
        ];
        $row += $table === 'ccpet_traslados' ? ['tipo' => 'C'] : ['tipo_cuenta' => ''];
        if ($table === 'ccpet_adiciones') {
            $row += ['origen' => '', 'clasificador' => ''];
        }
        $this->seed($table, [...$row, ...$values]);
    }
}
