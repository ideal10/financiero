<?php
/** @var Mysql $con */
/*
 * The name staff give each file of a contract registration's "Otro"
 * (precontractual, contractual) and "Informes" (postcontractual)
 * documents, which take several files.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato_documentos
            ADD COLUMN IF NOT EXISTS nombre VARCHAR(200) NOT NULL DEFAULT '' AFTER tipo
        ", []);
    }

    public function down(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato_documentos
            DROP COLUMN IF EXISTS nombre
        ", []);
    }
};
?>
