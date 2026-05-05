<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS tesoindustriaretenciones_cab (
            id int(11) NOT NULL AUTO_INCREMENT,
            fecha date NOT NULL,
            periodo varchar(20) NOT NULL,
            mes varchar(40) NOT NULL,
            valor double NOT NULL,
            tercero varchar(50) NOT NULL,
            banco varchar(50) NOT NULL,
            concepto varchar(500) NOT NULL,
            estado enum('S','N','R') NOT NULL,
            vigencia varchar(4) NOT NULL,
            sanciones double NOT NULL,
            intereses double NOT NULL,
            PRIMARY KEY (id)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS tesoindustriaretenciones_cab",[]);
    }
};
?>