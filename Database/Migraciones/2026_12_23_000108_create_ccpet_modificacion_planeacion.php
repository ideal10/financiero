<?php
/** @var Mysql $con */
/*
 * Los rubros que tenía el acto de Planeación la última vez que Presupuesto
 * los revisó, uno por acto y tipo de modificación (1 adición, 2 reducción,
 * 3 traslado), para avisar si Planeación los cambia después
 * (Modules\Presupuesto\Modificaciones\RevisionPlaneacionRepository).
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS ccpet_modificacion_planeacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_acuerdo INT NOT NULL,
                tipo TINYINT NOT NULL,
                plan_acuerdo_id INT NOT NULL,
                rubros LONGTEXT NOT NULL,
                usuario_id INT NOT NULL DEFAULT 0,
                fecha DATETIME NOT NULL,
                UNIQUE KEY acuerdo_tipo (id_acuerdo, tipo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccpet_modificacion_planeacion", []);
    }
};
