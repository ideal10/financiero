<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg;

use App\Audit\AuditContext;
use App\Query;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables of the MIPG settings, with the
 * columns of the production ones, and:
 * - the attachments 1 RUT and 2 CONTRATO (inactive), and 3 without status;
 * - the areas "01" GERENCIA PUBLICA, "1" PRACTICANTE and "02" HACIENDA;
 * - the dependencies 1 and 2, the salary levels 5 and 10;
 * - the positions 1 Alcalde (its own boss) and 2 Tesorero, who reports to it;
 * - the requirements 1 and 2, active, and 3, inactive;
 * - the employees 100 and 200, the third party 300, who is not one, and the
 *   assignment 1 of 100 as Alcalde.
 */
trait ParametroTables
{
    use ThrowawayDatabase;

    private function parameterDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        foreach ([
            'CREATE TABLE calanexos (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE admareas (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            "CREATE TABLE planaccargos (codcargo INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codpadre INT(11) NOT NULL, nombrecargo VARCHAR(100) NOT NULL, dependencia INT(11) NOT NULL, clasificacion INT(11) NOT NULL, estado VARCHAR(2) NOT NULL, tipo VARCHAR(6) NOT NULL DEFAULT '0', grado SMALLINT(6) NOT NULL) CHARSET=latin1",
            'CREATE TABLE planaccargos_requisitos (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cargo_id INT(11) NOT NULL, requisito_id INT(11) NOT NULL)',
            'CREATE TABLE planacareas (codarea INT(11) NOT NULL PRIMARY KEY, nombrearea VARCHAR(100) NOT NULL, codpadrearea INT(11) NOT NULL, estado VARCHAR(2) NOT NULL) CHARSET=latin1',
            'CREATE TABLE humnivelsalarial (id_nivel MEDIUMINT(9) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE hum_caracterizacion_funciones (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, orden INT(11) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE hum_caracterizacion_tipo (id INT(11) NOT NULL PRIMARY KEY, funcion_id INT(11) NOT NULL, orden INT(11) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE hum_caracterizacion_requisito (id INT(11) NOT NULL PRIMARY KEY, tipo_id INT(11) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE planestructura_terceros (codestter INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codcargo VARCHAR(20) NOT NULL, cedulanit VARCHAR(20) NOT NULL, estado VARCHAR(3) NOT NULL) CHARSET=latin1',
            "CREATE TABLE terceros (cedulanit VARCHAR(50) NOT NULL PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL, apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', empleado VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, persona INT NOT NULL DEFAULT 2) CHARSET=latin1",
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            "INSERT INTO calanexos VALUES (1, 'RUT', 'S'), (2, 'CONTRATO', 'N'), (3, 'SIN ESTADO', '')",
            "INSERT INTO admareas VALUES ('01', 'GERENCIA PUBLICA', 'S'), ('1', 'PRACTICANTE', 'S'), ('02', 'HACIENDA', 'S')",
            "INSERT INTO planacareas VALUES (1, 'DESPACHO', 0, 'S'), (2, 'HACIENDA', 0, 'S')",
            "INSERT INTO humnivelsalarial VALUES (5, 'SECRETARIO', 'S'), (10, 'ALCALDE', 'S')",
            "INSERT INTO planaccargos (codcargo, codpadre, nombrecargo, dependencia, clasificacion, estado, tipo, grado) VALUES (1, 1, 'Alcalde', 1, 10, 'S', '0', 0), (2, 1, 'Tesorero', 2, 5, 'S', '0', 0)",
            "INSERT INTO hum_caracterizacion_funciones VALUES (1, 'Funciones', 2, 'S'), (2, 'Requisitos', 1, 'S')",
            "INSERT INTO hum_caracterizacion_tipo VALUES (1, 1, 1, 'Responsabilidades', 'S'), (2, 2, 1, 'Carrera', 'S'), (3, 2, 2, 'Sin requisitos', 'S')",
            "INSERT INTO hum_caracterizacion_requisito VALUES (1, 1, 'Llevar el control de ingresos', 'S'), (2, 2, 'Contaduría', 'S'), (3, 2, 'Anterior', 'N')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1, empleado, estado) VALUES ('100', 'ANA', 'PEREZ', '1', 'S'), ('200', 'LUIS', 'DIAZ', '1', 'S'), ('300', 'MARIA', 'LOPEZ', '0', 'S')",
            "INSERT INTO planestructura_terceros VALUES (1, '1', '100', 'S')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * The entity of parameterDatabase(): its row, with the parameters of
     * other screens changed from their defaults, two active modules and one
     * inactive, each with its e-mail except Tesoreria.
     */
    private function entityDatabase(): mysqli
    {
        $con = $this->parameterDatabase();
        foreach ([
            "CREATE TABLE configbasica (nit VARCHAR(30) NOT NULL PRIMARY KEY, razonsocial VARCHAR(200) NOT NULL, direccion VARCHAR(150) NOT NULL, telefono VARCHAR(100) NOT NULL, web VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL, representante VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, codcontaduria VARCHAR(20) NOT NULL, igac VARCHAR(30) NOT NULL, sigla VARCHAR(20) NOT NULL, liquidacion VARCHAR(10) NOT NULL, orden VARCHAR(10) NOT NULL, cedulareplegal VARCHAR(20) NOT NULL, depto VARCHAR(5) NOT NULL, mnpio VARCHAR(5) NOT NULL, tipo_entidad ENUM('','EG','EO','RG','RS') NOT NULL, art_predial VARCHAR(200) NOT NULL, art_notificacion VARCHAR(200) NOT NULL, arl_doc INT(11) NOT NULL, arl_nombre VARCHAR(200) NOT NULL, icbf_doc INT(11) NOT NULL, icbf_nombre VARCHAR(200) NOT NULL, sena_doc INT(11) NOT NULL, sena_nombre VARCHAR(200) NOT NULL, istec_doc INT(11) NOT NULL, istec_nombre VARCHAR(200) NOT NULL, cajac_doc INT(11) NOT NULL, cajac_nombre VARCHAR(200) NOT NULL, esap_cod INT(11) NOT NULL, esap_nombre VARCHAR(200) NOT NULL, version INT(2) NOT NULL DEFAULT 1, area VARCHAR(2) NOT NULL DEFAULT 'S', redondeo_miles VARCHAR(2) NOT NULL DEFAULT 'N', restriccion_fechas VARCHAR(2) NOT NULL DEFAULT 'S', secop TINYINT(1) NOT NULL DEFAULT 1, formato_rubro INT(11) NOT NULL DEFAULT 1, pague_hasta DOUBLE NOT NULL DEFAULT 0, pdf_factura INT(11) NOT NULL DEFAULT 0, meta TINYINT(4) NOT NULL DEFAULT 1) CHARSET=latin1",
            'CREATE TABLE configbasica_modulos (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, correo TEXT NOT NULL)',
            'CREATE TABLE modulos (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_modulo INT(11) NOT NULL, nombre VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE danedpto (id_dpto INT(11) NOT NULL, danedpto VARCHAR(7) NOT NULL, nombredpto VARCHAR(100) NOT NULL) CHARSET=latin1',
            'CREATE TABLE danemnpio (id_mnpio INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, danedpto VARCHAR(7) NOT NULL, danemnpio VARCHAR(7) NOT NULL, nom_mnpio VARCHAR(100) NOT NULL) CHARSET=latin1',
            "INSERT INTO configbasica (nit, razonsocial, direccion, telefono, web, email, representante, estado, codcontaduria, igac, sigla, liquidacion, orden, cedulareplegal, depto, mnpio, tipo_entidad, art_predial, art_notificacion, arl_doc, arl_nombre, istec_doc, secop, formato_rubro, pague_hasta, pdf_factura, meta) VALUES ('800-1', 'MUNICIPIO', 'CALLE 1', '', '', '', 'ALCALDE ANTERIOR', 'S', '', '', 'MUN', 'N', 'Mnpal', '999', '50', '001', 'EG', 'art 5', 'art 6', 860011153, 'POSITIVA', 0, 0, 2, 1, 1, 0)",
            "INSERT INTO modulos (id_modulo, nombre, estado) VALUES (4, 'Tesoreria', '1'), (1, 'Contabilidad', '1'), (3, 'Presupuesto', '0')",
            "INSERT INTO configbasica_modulos (modulo_id, correo) VALUES (1, 'conta@x.co'), (3, 'ppto@x.co')",
            "INSERT INTO danedpto VALUES (1, '50', 'META'), (2, '05', 'ANTIOQUIA')",
            "INSERT INTO danemnpio (danedpto, danemnpio, nom_mnpio) VALUES ('50', '001', 'VILLAVICENCIO'), ('05', '002', 'ABEJORRAL')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1, razonsocial, empleado, estado) VALUES ('899999239', '', '', 'ICBF', '0', 'S'), ('9999999999', '', '', 'GRANDE', '0', 'S'), ('55', 'X', 'Y', '', '0', 'N')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private static function auditContext(): AuditContext
    {
        return new AuditContext(13, 442, 3, '10.0.0.1', '2026-12-22 09:30:00');
    }

    /**
     * @return array{accion: string, consecutivo: string, cabecera: list<string>, lineas: list<string>}
     */
    private static function lastAudit(mysqli $con): array
    {
        $row = Query::select($con, 'SELECT accion, consecutivo, detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0];
        $detail = json_decode((string) $row['detalle'], true);

        return ['accion' => $row['accion'], 'consecutivo' => $row['consecutivo'], 'cabecera' => $detail['cabecera'], 'lineas' => $detail['detalle']['contenido']];
    }

    private static function auditCount(mysqli $con): int
    {
        return (int) Query::select($con, 'SELECT COUNT(*) AS n FROM auditoria')[0]['n'];
    }
}
