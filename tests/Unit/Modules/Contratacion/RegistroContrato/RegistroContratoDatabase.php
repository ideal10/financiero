<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables the contract registration screens
 * read and write, with the columns of the production tables, in strict
 * mode so a write that leaves out a required column fails.
 */
trait RegistroContratoDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function registroDatabase(): void
    {
        $con = $this->throwawayDatabase();
        foreach ([
            "CREATE TABLE ccp_registro_contrato (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT NOT NULL, contrato VARCHAR(100) NOT NULL, fecha DATE NOT NULL,
                vigencia VARCHAR(5) NOT NULL, cdp SMALLINT NOT NULL, tercero VARCHAR(50) NOT NULL, id_paa INT NOT NULL, cod_paa INT NOT NULL,
                modalidad VARCHAR(50) NOT NULL, tipo_contrato INT NOT NULL, valor DOUBLE NOT NULL, plazo VARCHAR(20) NOT NULL,
                plazo_dias INT NOT NULL, garantias ENUM('N','S') NOT NULL, anexo TEXT NOT NULL, objeto VARCHAR(800) NOT NULL,
                estado ENUM('S','N','A') NOT NULL, forma_pago TEXT NOT NULL, cuenta_banco VARCHAR(20) NOT NULL, fecha_inicio DATE DEFAULT NULL,
                fecha_terminacion DATE DEFAULT NULL, secop_codigo VARCHAR(100) DEFAULT NULL, secop_url VARCHAR(255) DEFAULT NULL,
                es_adicion TINYINT(1) NOT NULL DEFAULT 0, tipo_documento INT NOT NULL DEFAULT 0, supervisor INT NOT NULL DEFAULT 0,
                ingresa_almacen CHAR(1) NOT NULL DEFAULT 'N', tipo_contrato_gobernacion INT NOT NULL DEFAULT 1, tipo_secop INT NOT NULL DEFAULT 4,
                cesion_contrato VARCHAR(50) NOT NULL, es_reserva TINYINT(1) NOT NULL DEFAULT 0
            )",
            'CREATE TABLE ccp_registro_contrato_det (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT NOT NULL, vigencia VARCHAR(5) NOT NULL, cod_articulo INT NOT NULL, descripcion VARCHAR(300) NOT NULL,
                unidad VARCHAR(50) NOT NULL, cantidad DOUBLE NOT NULL, valor_unitario DOUBLE NOT NULL, valor_total DOUBLE NOT NULL
            )',
            "CREATE TABLE ccp_registro_contrato_adiciones (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, registro_id INT NOT NULL, registro_id_principal INT NOT NULL, cdp INT NOT NULL,
                estado ENUM('S','N') NOT NULL DEFAULT 'S', fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",
            'CREATE TABLE ccp_registro_contrato_documentos (
                id INT NOT NULL, codigo INT NOT NULL, nombre_tipo VARCHAR(100) NOT NULL, tipo VARCHAR(100) NOT NULL, nombre VARCHAR(200) NOT NULL DEFAULT \'\', ruta VARCHAR(200) NOT NULL, subido_por VARCHAR(25) NOT NULL DEFAULT \'\', subido_en DATETIME NULL DEFAULT NULL, estado CHAR(1) NOT NULL DEFAULT \'S\', eliminado_por VARCHAR(25) NOT NULL DEFAULT \'\', eliminado_en DATETIME NULL DEFAULT NULL,
                fecha DATE NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE TABLE ccp_contratos_gobernacion (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10) NOT NULL, nombre VARCHAR(200) NOT NULL)',
            'CREATE TABLE ccp_contratos_secop (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo TINYINT NOT NULL, nombre VARCHAR(200) NOT NULL)',
            "CREATE TABLE terceros (
                id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '',
                apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '',
                direccion VARCHAR(100) NOT NULL DEFAULT '', celular VARCHAR(50) NOT NULL DEFAULT '', email VARCHAR(80) NOT NULL DEFAULT '',
                tipodoc INT NOT NULL DEFAULT 0, cedulanit VARCHAR(50) NOT NULL, depto VARCHAR(10) NOT NULL DEFAULT '', mnpio VARCHAR(10) NOT NULL DEFAULT '',
                estado VARCHAR(1) NOT NULL DEFAULT 'S', UNIQUE KEY cedulanit (cedulanit), persona INT NOT NULL DEFAULT 2
            )",
            'CREATE TABLE teso_cuentas_terceros (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_tercero INT NOT NULL, tipo_cuenta VARCHAR(9) NOT NULL, codigo_banco VARCHAR(3) NOT NULL, numero_cuenta VARCHAR(20) NOT NULL)',
            'CREATE TABLE hum_bancosfun (codigo VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL)',
            "CREATE TABLE ccpetcdp (
                id_cdp INT NOT NULL AUTO_INCREMENT, vigencia SMALLINT NOT NULL, consvigencia SMALLINT NOT NULL, fecha DATE NOT NULL, valor DOUBLE NOT NULL,
                estado VARCHAR(1) NOT NULL DEFAULT 'S', objeto VARCHAR(800) NOT NULL DEFAULT '', tipo_mov VARCHAR(3) NOT NULL DEFAULT '201',
                PRIMARY KEY (id_cdp, vigencia, consvigencia, tipo_mov)
            )",
            "CREATE TABLE ccpetcdp_detalle (
                id_cdpdetalle INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT NOT NULL,
                cuenta VARCHAR(30) NOT NULL DEFAULT '', fuente VARCHAR(30) NOT NULL DEFAULT '', valor DOUBLE NOT NULL DEFAULT 0,
                tipo_mov VARCHAR(3) NOT NULL DEFAULT '201', indicador_producto VARCHAR(30) NOT NULL DEFAULT '', bpim VARCHAR(50) NOT NULL DEFAULT '',
                area VARCHAR(10) DEFAULT NULL
            )",
            'CREATE TABLE planacareas (codarea INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombrearea VARCHAR(100) NOT NULL, codpadrearea INT NOT NULL DEFAULT 0, estado VARCHAR(2) NOT NULL)',
            'CREATE TABLE ccpet_solicitud_cdp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_solicitud_cdp INT NOT NULL, vigencia VARCHAR(4) NOT NULL, consecutivo INT NOT NULL)',
            "CREATE TABLE plan_solicitud_cdp (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL DEFAULT '2026', id_paa INT NOT NULL DEFAULT 0,
                tipo_contrato_o_acto INT NOT NULL DEFAULT 0, tipo_contrato INT NOT NULL DEFAULT 0, numero_acto INT NOT NULL DEFAULT 0, fecha_acto DATE NOT NULL DEFAULT '0000-00-00'
            )",
            "CREATE TABLE contraplancompras (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codplan VARCHAR(11) NOT NULL, duracionest VARCHAR(20) NOT NULL DEFAULT '', modalidad VARCHAR(2) NOT NULL)",
            'CREATE TABLE plan_modalidad_seleccion (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT NOT NULL, nombre VARCHAR(200) NOT NULL)',
            'CREATE TABLE planaccargos (codcargo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombrecargo VARCHAR(100) NOT NULL)',
            'CREATE TABLE planestructura_terceros (codestter INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codcargo VARCHAR(20) NOT NULL, cedulanit VARCHAR(20) NOT NULL, estado VARCHAR(3) NOT NULL)',
            "CREATE TABLE almarticulos (codigo VARCHAR(30) NOT NULL, nombre VARCHAR(300) NOT NULL, codunspsc VARCHAR(10) NOT NULL DEFAULT '', grupoinven VARCHAR(6) NOT NULL, estado ENUM('S','N') NOT NULL, PRIMARY KEY (codigo, grupoinven))",
            'CREATE TABLE almarticulos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, articulo VARCHAR(30) NOT NULL, unidad VARCHAR(50) NOT NULL, factor DOUBLE NOT NULL DEFAULT 1, principal INT NOT NULL DEFAULT 0)',
            'CREATE TABLE ccpet_funciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE ccpet_auditoria (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ccpet_funciones_id INT NOT NULL, nombre VARCHAR(255) NOT NULL, accion TEXT NOT NULL,
                cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) NOT NULL
            )',
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
            'CREATE TABLE docindentidad (id_tipodocid INT NOT NULL PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE danedpto (danedpto VARCHAR(7) NOT NULL, nombredpto VARCHAR(100) NOT NULL)',
            'CREATE TABLE danemnpio (id_mnpio INT NOT NULL AUTO_INCREMENT PRIMARY KEY, danedpto VARCHAR(7) NOT NULL, danemnpio VARCHAR(7) NOT NULL, nom_mnpio VARCHAR(100) NOT NULL)',
            "CREATE TABLE ccpetrp (
                vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT NOT NULL, idcdp SMALLINT NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL,
                tipo_mov VARCHAR(3) NOT NULL DEFAULT '201', PRIMARY KEY (vigencia, consvigencia, tipo_mov)
            )",
        ] as $sql) {
            $con->query($sql);
        }
        $con->query("INSERT INTO ccpet_funciones (id, nombre) VALUES (3, 'Registro Contrato')");

        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
    }

    /**
     * A stored registration; $values override the defaults.
     *
     * @param  array<string, mixed>  $values
     */
    private function registration(int $number, array $values = []): int
    {
        return (int) $this->db->table('ccp_registro_contrato')->insertGetId([
            'codigo' => $number, 'contrato' => 'C-'.$number, 'fecha' => '2026-03-10', 'vigencia' => '2026', 'cdp' => $number, 'tercero' => '900123',
            'id_paa' => 0, 'cod_paa' => 0, 'modalidad' => '', 'tipo_contrato' => 4, 'valor' => 1000, 'plazo' => '3', 'plazo_dias' => 0,
            'garantias' => 'N', 'anexo' => '', 'objeto' => 'Objeto '.$number, 'estado' => 'S', 'forma_pago' => 'Mensual', 'cuenta_banco' => '',
            'secop_codigo' => 'S-'.$number, 'cesion_contrato' => '',
            ...$values,
        ]);
    }

    private function thirdParty(string $document, string $company = '', array $values = []): int
    {
        return (int) $this->db->table('terceros')->insertGetId(['cedulanit' => $document, 'razonsocial' => $company, ...$values]);
    }

    /**
     * A CDP's creation movement, with one detail line.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $detail
     */
    private function cdp(int $number, array $values = [], array $detail = []): void
    {
        $this->db->table('ccpetcdp')->insert(['vigencia' => 2026, 'consvigencia' => $number, 'fecha' => '2026-03-01', 'valor' => 5000, 'objeto' => 'CDP '.$number, ...$values]);
        $this->db->table('ccpetcdp_detalle')->insert(['vigencia' => (string) ($values['vigencia'] ?? '2026'), 'consvigencia' => $number, 'cuenta' => '2.1', 'fuente' => '1.2', 'valor' => 5000, ...$detail]);
    }
}
