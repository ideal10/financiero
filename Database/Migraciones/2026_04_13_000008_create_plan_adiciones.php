<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS plan_adiciones (
        id_adicion int(11) NOT NULL AUTO_INCREMENT,
        id_acuerdo int(11) NOT NULL,
        fecha date NOT NULL,
        vigencia varchar(4) NOT NULL,
        tipo_cuenta varchar(15) NOT NULL,
        tipo_gasto varchar(15) NOT NULL,
        seccion_presupuestal varchar(3) NOT NULL,
        medio_pago enum('CSF','SSF') NOT NULL,
        codigo_vigenciag varchar(10) NOT NULL,
        bpim varchar(20) NOT NULL,
        programatico varchar(30) NOT NULL,
        cuenta varchar(50) NOT NULL,
        fuente varchar(30) NOT NULL,
        valor double NOT NULL,
        estado varchar(1) NOT NULL,
        origen varchar(2) NOT NULL,
        clasificador varchar(20) NOT NULL,
        area varchar(10) DEFAULT NULL,
        meta varchar(200) NOT NULL,
        PRIMARY KEY (`id_adicion`)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS plan_adiciones",[]);
    }
};
?>