<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\DevolucionComision\AuditoriaDevolucion;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables of the commission refunds and what
 * their screens read, with the columns of the production ones, and the data
 * every test starts from: the user jdoe (free to change documents from
 * 2026-01-01), the obligation 10 (to pay 1,000 minus 100 withheld, for ANA
 * PEREZ, budget section 5 → cost center 02, accounts 5101 then 5102), the
 * reversed obligation 11 and the annulled 12 (the three of them commissions), the
 * obligation 13 that is not one, and the active bank account
 * 123-45 at 111005 of BANCO AGRARIO.
 */
trait RefundTables
{
    use ThrowawayDatabase;

    private function refundDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        foreach ([
            'CREATE TABLE teso_devolucion_comision (id INT(11) NOT NULL AUTO_INCREMENT, fecha DATE NOT NULL, cod_obligacion INT(11) NOT NULL, valor_obligacion DOUBLE NOT NULL, valor_devolucion DOUBLE NOT NULL, cuenta_bancaria VARCHAR(20) NOT NULL, cuenta_contable VARCHAR(20) NOT NULL, detalle TEXT NOT NULL, estado CHAR(1) NOT NULL, PRIMARY KEY (id), KEY cod_obligacion (cod_obligacion))',
            'CREATE TABLE teso_legalizacion (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo INT NOT NULL UNIQUE, fecha DATE NOT NULL, cod_obligacion INT NOT NULL, valor_obligacion DOUBLE NOT NULL, valor_legalizacion DOUBLE NOT NULL, detalle TEXT NOT NULL, estado CHAR(1) NOT NULL)',
            "CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, id_rp INT(11) NOT NULL, tercero VARCHAR(30) NOT NULL, conceptorden VARCHAR(300) NOT NULL, valorpagar DOUBLE NOT NULL, valorretenciones DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '')",
            "CREATE TABLE tesoordenpago_cuenta (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT(11) NOT NULL, cuenta_deb VARCHAR(20) NOT NULL, cuenta_cred VARCHAR(20) NOT NULL, estado ENUM('S','N') NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL)",
            "CREATE TABLE tesoordenpago_comision (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, orden_id INT NOT NULL, comision VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT(11) NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            'CREATE TABLE teso_funciones (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE teso_auditoria (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, teso_funciones_id INT(11) NOT NULL, nombre VARCHAR(255) DEFAULT NULL, accion TEXT DEFAULT NULL, cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL, nom_usu VARCHAR(100) NOT NULL, usu_usu VARCHAR(50) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }

        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO teso_funciones (id, nombre) VALUES (11, 'Legalizacion Comision'), (12, 'Devolucion Comision')",
            "INSERT INTO usuarios VALUES ('jdoe', 'Jane Doe', 'jdoe')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO')",
            "INSERT INTO tesoordenpago VALUES (10, '2026-02-01', '2026', 3, '900', 'VIATICOS COMISION BOGOTA', 1000, 100, 'S', '201')",
            "INSERT INTO tesoordenpago VALUES (11, '2026-02-01', '2026', 4, '900', 'REVERSADA', 500, 0, 'R', '201')",
            "INSERT INTO tesoordenpago VALUES (12, '2026-02-01', '2026', 5, '900', 'ANULADA', 300, 0, 'N', '201')",
            "INSERT INTO tesoordenpago VALUES (13, '2026-02-01', '2026', 6, '900', 'ARRIENDO', 700, 0, 'S', '201')",
            "INSERT INTO tesoordenpago_comision (orden_id, comision) VALUES (10, 'S'), (11, 'S'), (12, 'S'), (13, 'N')",
            "INSERT INTO tesoordenpago_cuenta (id_orden, cuenta_deb, cuenta_cred, estado, seccion_presupuestal) VALUES (10, '5101', '2401', 'S', '5'), (10, '5102', '2401', 'S', '6'), (12, '5103', '2401', 'S', '9')",
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (5, '02'), (6, '03')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'CUENTA CORRIENTE AGRARIO', 'Auxiliar'), ('5101', 'VIATICOS', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function audit(int $moduleId = 4): AuditoriaDevolucion
    {
        return new AuditoriaDevolucion(new AuditContext($moduleId, 77, 3, '10.0.0.1', '2026-03-10 08:00:00'), 'jdoe', 'jdoe', 'DEVOLUCIÓN DE COMISIÓN');
    }

    /**
     * Una legalización de la obligación, sin sus gastos ni su comprobante.
     */
    private function savedSettlement(mysqli $con, int $obligation, string $value, string $status = 'S'): void
    {
        Query::execute(
            $con,
            "INSERT INTO teso_legalizacion (consecutivo, fecha, cod_obligacion, valor_obligacion, valor_legalizacion, detalle, estado) SELECT COALESCE(MAX(consecutivo), 0) + 1, '2026-03-05', ?, 900, ?, 'GASTOS', ? FROM teso_legalizacion",
            [(string) $obligation, $value, $status],
        );
    }

    /**
     * A refund as the legacy screen saved it, without its voucher.
     */
    private function savedRefund(mysqli $con, int $obligation = 10, string $date = '2026-03-10', string $status = 'S', string $value = '200', string $detail = 'REINTEGRO'): int
    {
        Query::execute(
            $con,
            "INSERT INTO teso_devolucion_comision (fecha, cod_obligacion, valor_obligacion, valor_devolucion, cuenta_bancaria, cuenta_contable, detalle, estado) VALUES (?, ?, '900', ?, '123-45', '111005', ?, ?)",
            [$date, (string) $obligation, $value, $detail, $status],
        );

        return (int) $con->insert_id;
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
