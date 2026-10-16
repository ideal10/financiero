<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ccpet_reversion_rubros (
        id_rubro INT NOT NULL AUTO_INCREMENT,
        fecha DATE NOT NULL,
        concepto VARCHAR(200) NOT NULL,
        total DOUBLE NOT NULL,
        estado VARCHAR(1) NOT NULL ,
        PRIMARY KEY (id_rubro)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccpet_reversion_rubros",[]);
    }
};
?>