<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ccp_registro_contrato_adiciones (
            id int NOT NULL AUTO_INCREMENT,
            registro_id int NOT NULL,
            registro_id_principal int NOT NULL,
            cdp int NOT NULL,
            estado enum('S','N') NOT NULL DEFAULT 'S',
            fecha_creacion datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            fecha_actualizacion datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        )";

        $this->con->update($sql, []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccp_registro_contrato_adiciones", []);
    }
};
?>