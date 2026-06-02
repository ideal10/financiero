<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS param_cuentas_reporte (
        id int NOT NULL AUTO_INCREMENT,
        cuenta varchar(100) NOT NULL,
        tipo_reporte varchar(100) not null,
        corriente tinyint not null,
        no_corriente tinyint not null,
        ingresos_operacionales tinyint not null,
        ingresos_no_operacionales tinyint not null,
        gastos_operacionales tinyint not null,
        gastos_no_operacionales tinyint not null,
        costos_venta tinyint not null,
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