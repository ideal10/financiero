<?php
/** @var Mysql $con */
/*
 * Préstamos de los expedientes en papel (Modules\Mipg\GestionDocumental\Prestamos).
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_prestamo (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                vigencia SMALLINT NOT NULL,
                numero INT NOT NULL,
                expediente_id INT NOT NULL,
                funcionario VARCHAR(50) NOT NULL,
                motivo VARCHAR(300) NOT NULL,
                vence DATE NOT NULL,
                estado ENUM('solicitado','entregado','devuelto','rechazado') NOT NULL DEFAULT 'solicitado',
                folios INT NOT NULL DEFAULT 0,
                solicitado_por VARCHAR(50) NOT NULL,
                solicitado_en DATETIME NOT NULL,
                entregado_por VARCHAR(50) NOT NULL DEFAULT '',
                entregado_en DATETIME NULL DEFAULT NULL,
                recibido_por VARCHAR(50) NOT NULL DEFAULT '',
                recibido_en DATETIME NULL DEFAULT NULL,
                nota VARCHAR(300) NOT NULL DEFAULT '',
                UNIQUE KEY gd_prestamo_numero (vigencia, numero),
                KEY gd_prestamo_expediente (expediente_id, estado),
                KEY gd_prestamo_vence (estado, vence),
                CONSTRAINT gd_prestamo_expediente FOREIGN KEY (expediente_id) REFERENCES gd_expediente (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS gd_prestamo", []);
    }
};
