<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS plan_solicitud_proyectos_det_actividades (
        id int(11) NOT NULL AUTO_INCREMENT,
        solicitud_id int(11) NOT NULL,
        producto varchar(20) NOT NULL,
        descripcion text NOT NULL,
        indicador varchar(20) NOT NULL,
        banco_proyecto_id int(11) NOT NULL,
        PRIMARY KEY (id),
        KEY idx_solicitud_id (solicitud_id)
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ayuda",[]);
    }
};
?>