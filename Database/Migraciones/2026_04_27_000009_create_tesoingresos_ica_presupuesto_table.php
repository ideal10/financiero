<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS  tesoingresos_ica_presupuesto (
        id_det int NOT NULL AUTO_INCREMENT,
        codigo varchar(4) NOT NULL,
        concepto varchar(4) NOT NULL,
        modulo varchar(2) NOT NULL,
        tipoconce varchar(2) NOT NULL,
        porcentaje varchar(5) NOT NULL,
        cuentapres varchar(50) NOT NULL,
        cuenta_clasificadora varchar(50) NOT NULL,
        estado varchar(1) NOT NULL,
        vigencia varchar(4) NOT NULL,
        fuente varchar(50) NOT NULL,
        seccion_presupuestal varchar(50) NOT NULL,
        PRIMARY KEY (id_det)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS tesoingresos_ica_presupuesto",[]);
    }
};
?>