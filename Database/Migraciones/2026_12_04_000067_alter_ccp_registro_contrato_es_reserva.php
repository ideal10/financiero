<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $def = $this->schema->dialect()->driver() === 'sqlsrv'
            ? 'BIT NOT NULL DEFAULT 0'
            : 'BOOLEAN NOT NULL DEFAULT FALSE';
        $this->schema->addColumnIfNotExists('ccp_registro_contrato', 'es_reserva', $def);
    }

    public function down(){
        $this->schema->dropColumnIfExists('ccp_registro_contrato', 'es_reserva');
    }
};
