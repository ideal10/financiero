<?php
/**
 * Las solicitudes de certificado y de modificación del PAA
 * (Modules\Almacen\SolicitudPaa). Los códigos son los que se piden certificar
 * o los que quedarían en el PAA; inve_solicitud_paa_cambio tiene los demás
 * datos propuestos y, desde que se aprueba, cómo estaba el PAA antes.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS inve_solicitud_paa (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                vigencia VARCHAR(4) NOT NULL,
                consecutivo INT NOT NULL,
                tipo CHAR(1) NOT NULL COMMENT 'C certificado, M modificación',
                paa_id INT NOT NULL COMMENT 'contraplancompras.id',
                estado CHAR(1) NOT NULL COMMENT 'P pendiente, D devuelta, A aprobada, N anulada',
                usuario_id INT NOT NULL,
                fecha_registro DATETIME NOT NULL,
                valor DOUBLE NOT NULL DEFAULT 0,
                fecha_certificado DATE NULL,
                informacion VARCHAR(500) NOT NULL DEFAULT '',
                motivo VARCHAR(300) NOT NULL DEFAULT '',
                revisor_id INT NULL,
                fecha_revision DATETIME NULL,
                observacion VARCHAR(500) NOT NULL DEFAULT '',
                certificado_id INT NULL,
                UNIQUE KEY vigencia_consecutivo (vigencia, consecutivo),
                KEY paa_estado (paa_id, estado),
                KEY certificado (certificado_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS inve_solicitud_paa_codigo (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                solicitud_id INT NOT NULL,
                codigo VARCHAR(10) NOT NULL,
                KEY solicitud (solicitud_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS inve_solicitud_paa_cambio (
                solicitud_id INT NOT NULL PRIMARY KEY,
                fecharegistro DATE NOT NULL,
                fechaestinicio DATE NOT NULL,
                duracionest INT NOT NULL,
                dias INT NOT NULL,
                descripcion VARCHAR(800) NOT NULL,
                modalidad VARCHAR(20) NOT NULL,
                fuente VARCHAR(800) NOT NULL,
                valortotalest DOUBLE NOT NULL,
                valorestvigactual DOUBLE NOT NULL,
                requierevigfut VARCHAR(2) NOT NULL,
                estadovigfut VARCHAR(14) NOT NULL,
                contacto_respon VARCHAR(255) NOT NULL,
                anterior LONGTEXT NULL COMMENT 'JSON con la fila del PAA antes de aprobarla'
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ", []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS inve_solicitud_paa_cambio, inve_solicitud_paa_codigo, inve_solicitud_paa", []);
    }
};
