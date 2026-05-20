<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS param_cuentas_reporte (
        id int NOT NULL AUTO_INCREMENT,
        cuenta varchar(100) NOT NULL,
        corriente tinyint not null,
        no_corriente tinyint not null,
        PRIMARY KEY (id),
        INDEX cuenta(cuenta)
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS param_cuentas_reporte",[]);
    }
};
?>