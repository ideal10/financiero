<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS plan_solicitud_proyectos_cab_vigencias_futuras (
        id INT NOT NULL AUTO_INCREMENT, 
        solicitud_id INT(11) NOT NULL, 
        vigencia varchar(4) NOT NULL , 
        sector TEXT NOT NULL , 
        proyecto TEXT NOT NULL,
        fuente TEXT NOT NULL , 
        valor DOUBLE NOT NULL,
        PRIMARY KEY (id))";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS plan_solicitud_proyectos_cab_vigencias_futuras",[]);
    }
};
?>