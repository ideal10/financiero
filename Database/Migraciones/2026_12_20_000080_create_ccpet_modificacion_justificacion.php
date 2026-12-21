<?php
/** @var Mysql $con */
/*
 * The reason a budget modification was saved with unbalanced funding
 * sources, one per act and modification kind (1 addition, 2 reduction,
 * 3 transfer), shown on the screen and on its PDF and Excel certificate
 * (Modules\Presupuesto\Modificaciones\JustificacionFuentesRepository).
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS ccpet_modificacion_justificacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_acuerdo INT NOT NULL,
                tipo TINYINT NOT NULL,
                justificacion VARCHAR(300) NOT NULL,
                usuario_id INT NOT NULL DEFAULT 0,
                fecha DATETIME NULL DEFAULT NULL,
                UNIQUE KEY acuerdo_tipo (id_acuerdo, tipo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccpet_modificacion_justificacion", []);
    }
};
?>
