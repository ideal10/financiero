<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato_adiciones
            DROP COLUMN IF EXISTS codigo,
            DROP COLUMN IF EXISTS mes,
            DROP COLUMN IF EXISTS meses,
            DROP COLUMN IF EXISTS dias,
            DROP COLUMN IF EXISTS valor,
            ADD COLUMN IF NOT EXISTS registro_id int NOT NULL AFTER id,
            ADD COLUMN IF NOT EXISTS registro_id_principal int NOT NULL AFTER registro_id,
            ADD COLUMN IF NOT EXISTS cdp int NOT NULL AFTER registro_id_principal,
            ADD COLUMN IF NOT EXISTS estado enum('S','N') NOT NULL DEFAULT 'S' AFTER cdp,
            ADD COLUMN IF NOT EXISTS fecha_creacion datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER estado,
            ADD COLUMN IF NOT EXISTS fecha_actualizacion datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER fecha_creacion
        ", []);
    }   

    public function down(){}
};
?>