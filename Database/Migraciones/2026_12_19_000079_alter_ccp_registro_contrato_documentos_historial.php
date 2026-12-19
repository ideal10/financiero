<?php
/** @var Mysql $con */
/*
 * The history of a contract registration's files: who uploaded each one and
 * when, and its state, so deleting a file only marks it (estado 'N', with
 * who and when) and it can be restored.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato_documentos
            ADD COLUMN IF NOT EXISTS subido_por VARCHAR(25) NOT NULL DEFAULT '' AFTER ruta,
            ADD COLUMN IF NOT EXISTS subido_en DATETIME NULL DEFAULT NULL AFTER subido_por,
            ADD COLUMN IF NOT EXISTS estado CHAR(1) NOT NULL DEFAULT 'S' AFTER subido_en,
            ADD COLUMN IF NOT EXISTS eliminado_por VARCHAR(25) NOT NULL DEFAULT '' AFTER estado,
            ADD COLUMN IF NOT EXISTS eliminado_en DATETIME NULL DEFAULT NULL AFTER eliminado_por
        ", []);
    }

    public function down(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato_documentos
            DROP COLUMN IF EXISTS eliminado_en,
            DROP COLUMN IF EXISTS eliminado_por,
            DROP COLUMN IF EXISTS estado,
            DROP COLUMN IF EXISTS subido_en,
            DROP COLUMN IF EXISTS subido_por
        ", []);
    }
};
?>
