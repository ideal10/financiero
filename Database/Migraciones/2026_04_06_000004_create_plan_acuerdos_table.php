<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS plan_acuerdos (
        id_acuerdo int NOT NULL AUTO_INCREMENT,
        consecutivo int NOT NULL,
        numero_acuerdo varchar(200) NOT NULL,
        fecha date NOT NULL,
        vigencia varchar(4) NOT NULL,
        valoradicion double NOT NULL,
        valorreduccion double NOT NULL,
        valortraslado double NOT NULL,
        valorinicial double NOT NULL,
        estado varchar(1) NOT NULL,
        tipo varchar(1) NOT NULL,
        tipo_acto_adm int(1) NOT NULL,
        archivo varchar(255) NOT NULL,
        PRIMARY KEY (id_acuerdo),
        KEY numero_acuerdo (numero_acuerdo),
        KEY fecha (fecha),
        KEY estado (estado)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS plan_acuerdos",[]);
    }
};
?>