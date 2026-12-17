<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up()
    {
        $sql = "CREATE TABLE IF NOT EXISTS tesoegresos_retenciones (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_egreso INT UNSIGNED NOT NULL,
            id_orden INT UNSIGNED NOT NULL,
            id_retencion VARCHAR(4) NOT NULL,
            porcentaje DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            base DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            valor DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            estado CHAR(1) NOT NULL DEFAULT 'S',
            PRIMARY KEY (id),
            UNIQUE KEY uq_egreso_retencion (id_egreso, id_retencion),
            KEY idx_orden_retencion_estado (id_orden, id_retencion, estado)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci";

        $this->con->update($sql, []);
    }

    public function down()
    {
        $this->con->update("DROP TABLE IF EXISTS tesoegresos_retenciones", []);
    }
};
?>
