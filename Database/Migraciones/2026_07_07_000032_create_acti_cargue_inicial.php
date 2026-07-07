<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS acti_cargue_activos (id INT NOT NULL AUTO_INCREMENT , placa_ideal INT(11) NULL , placa_antigua TEXT NOT NULL , descripcion TEXT NOT NULL , responsable TEXT NOT NULL , cantidad INT(11) NOT NULL , estado VARCHAR(10) NOT NULL , referencia TEXT NOT NULL , modelo TEXT NOT NULL , serial TEXT NOT NULL , dependencia TEXT NOT NULL , ubicacion TEXT NOT NULL ,  fecha_compra DATE NOT NULL , valor DOUBLE NOT NULL , tipo_activo INT(11) NOT NULL , estado_carga BOOLEAN NOT NULL , fecha_carga DATE NOT NULL , PRIMARY KEY (id), UNIQUE (placa_ideal)) ENGINE = InnoDB;";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS acti_cargue_activos",[]);
    }
};
?>