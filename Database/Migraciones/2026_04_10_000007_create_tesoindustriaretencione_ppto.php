<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE tesoindustriaretencione_ppto (
        id float NOT NULL AUTO_INCREMENT,
        cuenta varchar(40) NOT NULL,
        idrecibo double NOT NULL,
        valor double NOT NULL,
        vigencia varchar(4) NOT NULL,
        tipo varchar(10) NOT NULL,
        ingreso varchar(20) NOT NULL,
        fuente varchar(30) NOT NULL,
        productoservicio varchar(30) NOT NULL,
        seccion_presupuestal varchar(2) NOT NULL,
        medio_pago varchar(3) NOT NULL,
        vigencia_gasto varchar(30) NOT NULL,
        PRIMARY KEY (id)
        ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS tesoindustriaretencione_ppto",[]);
    }
};
?>