<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS param_rubro_ingreso (
        id int NOT NULL AUTO_INCREMENT,
        cuenta varchar(100) NOT NULL,
        fuente varchar(100) NOT NULL,
        detalle_sectorial int,
        aplica_destinacion enum('SI','NO'),
        norma_tipo int,
        norma_numero varchar(100),
        norma_fecha date,
        PRIMARY KEY (id)
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS param_rubro_ingreso",[]);
    }
};
?>