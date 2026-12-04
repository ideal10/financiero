<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato
            ADD COLUMN IF NOT EXISTS es_reserva BOOLEAN NOT NULL DEFAULT 0
        ", []);
    }

    public function down(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato
            DROP COLUMN IF EXISTS es_reserva
        ", []);
    }
};
?>