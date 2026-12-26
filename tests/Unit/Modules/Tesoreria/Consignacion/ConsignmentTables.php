<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Consignacion;

use App\Audit\AuditContext;
use App\Query;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\Consignacion\Consignacion;
use Modules\Tesoreria\Consignacion\ConsignacionCatalog;
use Modules\Tesoreria\Consignacion\ConsignacionRecorder;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con las tablas de las consignaciones, con las columnas de
 * producción: la caja en 110505, dos cuentas bancarias activas y una cerrada,
 * los centros de costo 01 y 02, y el usuario jdoe, que puede cambiar
 * documentos desde 2020.
 */
trait ConsignmentTables
{
    use ThrowawayDatabase;

    private function consignmentDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        foreach ([
            'CREATE TABLE tesoconsignaciones_cab (id_consignacion INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp INT(11) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL)',
            'CREATE TABLE tesoconsignaciones (id_consignacion INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_consignacioncab INT(11) NOT NULL, fecha DATE NOT NULL, ntransaccion VARCHAR(50) NOT NULL, cc VARCHAR(4) NOT NULL, ncuentaban VARCHAR(40) NOT NULL, tercero VARCHAR(30) NOT NULL, tpago VARCHAR(1) NOT NULL, cheque VARCHAR(40) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoparametros (cuentapuente VARCHAR(20) NOT NULL, cuentacaja VARCHAR(20) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            'CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            "INSERT INTO tesoparametros VALUES ('', '110505')",
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final, tipo) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2020-01-01', '2025')",
            "INSERT INTO usuarios VALUES ('jdoe')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S'), ('02', 'SALUD', 'S'), ('03', 'CERRADO', 'N')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO'), ('801', 'BANCOLOMBIA')",
            "INSERT INTO cuentasnicsp VALUES ('110505', 'CAJA PRINCIPAL', 'Auxiliar'), ('111005', 'CUENTA CORRIENTE AGRARIO', 'Auxiliar'), ('111006', 'AHORROS BANCOLOMBIA', 'Auxiliar'), ('111007', 'CERRADA', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', ''), ('111006', '801', '678-90', 'Ahorros', 'S', ''), ('111007', '800', '000-00', 'Ahorros', 'N', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function consignment(mysqli $con, array $lines = [['transaccion' => 'T-1', 'cuenta' => '111005', 'cc' => '01', 'valor' => 1000]], string $date = '2026-03-10', string $concept = 'Recaudo de la semana'): Consignacion
    {
        return Consignacion::fromInput(['fecha' => $date, 'concepto' => $concept, 'lineas' => json_encode($lines)], new ConsignacionCatalog($con));
    }

    private function recorder(mysqli $con): ConsignacionRecorder
    {
        return new ConsignacionRecorder($con, new ConsignacionCatalog($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 120, 5, '10.0.0.1', '2026-12-25 10:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
