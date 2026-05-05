<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS plan_pdt (
        id int(11) PRIMARY KEY AUTO_INCREMENT NOT NULL ,
        nombre_pdt varchar(100) NOT NULL,
        periodo_gobierno_id int(11) NOT NULL,
        nombre_mandatario text NOT NULL,
        fecha_inicio date NOT NULL,
        fecha_final date NOT NULL,
        vision text NOT NULL,
        objetivos text NOT NULL,
        estado char(1) NOT NULL
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS plan_pdt",[]);
    }
};
?>