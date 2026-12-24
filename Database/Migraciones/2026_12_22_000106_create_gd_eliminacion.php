<?php
/** @var Mysql $con */
/*
 * Eliminación de expedientes (Modules\Mipg\GestionDocumental\Disposicion):
 * propuesta, publicación del inventario, observaciones, acta y ejecución. El
 * expediente y la lista de sus documentos se conservan; se borran los
 * archivos.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_eliminacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                vigencia SMALLINT NOT NULL,
                numero INT NOT NULL,
                motivo VARCHAR(500) NOT NULL,
                estado ENUM('propuesta','publicada','aprobada','ejecutada','anulada') NOT NULL DEFAULT 'propuesta',
                publicado_desde DATE NULL DEFAULT NULL,
                publicado_hasta DATE NULL DEFAULT NULL,
                publicado_en VARCHAR(300) NOT NULL DEFAULT '',
                acta_numero VARCHAR(50) NOT NULL DEFAULT '',
                acta_fecha DATE NULL DEFAULT NULL,
                metodo VARCHAR(300) NOT NULL DEFAULT '',
                creado_por VARCHAR(50) NOT NULL,
                creado_en DATETIME NOT NULL,
                terminado_por VARCHAR(50) NOT NULL DEFAULT '',
                terminado_en DATETIME NULL DEFAULT NULL,
                nota VARCHAR(300) NOT NULL DEFAULT '',
                UNIQUE KEY gd_eliminacion_numero (vigencia, numero)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_eliminacion_det (
                eliminacion_id INT NOT NULL,
                expediente_id INT NOT NULL,
                caja VARCHAR(20) NOT NULL DEFAULT '',
                carpeta VARCHAR(20) NOT NULL DEFAULT '',
                excluido_motivo VARCHAR(300) NOT NULL DEFAULT '',
                PRIMARY KEY (eliminacion_id, expediente_id),
                KEY gd_eliminacion_det_expediente (expediente_id),
                CONSTRAINT gd_eliminacion_det_eliminacion FOREIGN KEY (eliminacion_id) REFERENCES gd_eliminacion (id),
                CONSTRAINT gd_eliminacion_det_expediente FOREIGN KEY (expediente_id) REFERENCES gd_expediente (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_eliminacion_observacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                eliminacion_id INT NOT NULL,
                fecha DATE NOT NULL,
                persona VARCHAR(200) NOT NULL,
                texto VARCHAR(1000) NOT NULL,
                respuesta VARCHAR(1000) NOT NULL DEFAULT '',
                registrado_por VARCHAR(50) NOT NULL,
                KEY gd_eliminacion_observacion_eliminacion (eliminacion_id),
                CONSTRAINT gd_eliminacion_observacion_eliminacion FOREIGN KEY (eliminacion_id) REFERENCES gd_eliminacion (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        foreach (['gd_eliminacion_observacion', 'gd_eliminacion_det', 'gd_eliminacion'] as $tabla) {
            $this->con->update("DROP TABLE IF EXISTS {$tabla}", []);
        }
    }
};
