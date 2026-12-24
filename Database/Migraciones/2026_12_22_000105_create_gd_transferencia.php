<?php
/** @var Mysql $con */
/*
 * Transferencias de expedientes al archivo central (primaria) y al histórico
 * (secundaria) (Modules\Mipg\GestionDocumental\Transferencias). `aceptado`
 * queda en NULL hasta que el archivo recibe la transferencia.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_transferencia (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                vigencia SMALLINT NOT NULL,
                numero INT NOT NULL,
                tipo ENUM('primaria','secundaria') NOT NULL,
                dependencia INT NOT NULL,
                dependencia_nombre VARCHAR(150) NOT NULL,
                estado ENUM('enviada','recibida','anulada') NOT NULL DEFAULT 'enviada',
                observaciones VARCHAR(500) NOT NULL DEFAULT '',
                enviado_por VARCHAR(50) NOT NULL,
                enviado_en DATETIME NOT NULL,
                recibido_por VARCHAR(50) NOT NULL DEFAULT '',
                recibido_en DATETIME NULL DEFAULT NULL,
                nota VARCHAR(500) NOT NULL DEFAULT '',
                UNIQUE KEY gd_transferencia_numero (vigencia, numero),
                KEY gd_transferencia_dependencia (dependencia, estado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_transferencia_det (
                transferencia_id INT NOT NULL,
                expediente_id INT NOT NULL,
                aceptado TINYINT(1) NULL DEFAULT NULL,
                motivo VARCHAR(300) NOT NULL DEFAULT '',
                ubicacion_id INT NULL DEFAULT NULL,
                carpeta VARCHAR(20) NOT NULL DEFAULT '',
                PRIMARY KEY (transferencia_id, expediente_id),
                KEY gd_transferencia_det_expediente (expediente_id),
                CONSTRAINT gd_transferencia_det_transferencia FOREIGN KEY (transferencia_id) REFERENCES gd_transferencia (id),
                CONSTRAINT gd_transferencia_det_expediente FOREIGN KEY (expediente_id) REFERENCES gd_expediente (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        foreach (['gd_transferencia_det', 'gd_transferencia'] as $tabla) {
            $this->con->update("DROP TABLE IF EXISTS {$tabla}", []);
        }
    }
};
