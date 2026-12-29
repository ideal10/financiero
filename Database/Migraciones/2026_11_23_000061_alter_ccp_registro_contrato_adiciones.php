<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        foreach (['codigo', 'mes', 'meses', 'dias', 'valor'] as $col) {
            $this->schema->dropColumnIfExists('ccp_registro_contrato_adiciones', $col);
        }

        $isMysql = $this->schema->dialect()->isMysqlFamily();
        $estadoDef = $isMysql ? "ENUM('S','N') NOT NULL DEFAULT 'S'" : "VARCHAR(1) NOT NULL DEFAULT 'S'";
        $dtType = $this->schema->dialect()->driver() === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
        $updatedDef = $isMysql
            ? "{$dtType} NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
            : "{$dtType} NOT NULL DEFAULT CURRENT_TIMESTAMP";

        $this->schema->addColumnIfNotExists('ccp_registro_contrato_adiciones', 'registro_id', 'INT NOT NULL DEFAULT 0', 'id');
        $this->schema->addColumnIfNotExists('ccp_registro_contrato_adiciones', 'registro_id_principal', 'INT NOT NULL DEFAULT 0', 'registro_id');
        $this->schema->addColumnIfNotExists('ccp_registro_contrato_adiciones', 'cdp', 'INT NOT NULL DEFAULT 0', 'registro_id_principal');
        $this->schema->addColumnIfNotExists('ccp_registro_contrato_adiciones', 'estado', $estadoDef, 'cdp');
        $this->schema->addColumnIfNotExists('ccp_registro_contrato_adiciones', 'fecha_creacion', "{$dtType} NOT NULL DEFAULT CURRENT_TIMESTAMP", 'estado');
        $this->schema->addColumnIfNotExists('ccp_registro_contrato_adiciones', 'fecha_actualizacion', $updatedDef, 'fecha_creacion');
    }

    public function down(){}
};
