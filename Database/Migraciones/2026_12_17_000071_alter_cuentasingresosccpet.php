<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $def = $this->schema->dialect()->isMysqlFamily()
            ? 'TINYINT NOT NULL DEFAULT 0'
            : 'SMALLINT NOT NULL DEFAULT 0';
        $this->schema->addColumnIfNotExists('cuentasingresosccpet', 'cpc', $def);
    }

    public function down(){
        $this->schema->dropColumnIfExists('cuentasingresosccpet', 'cpc');
    }
};
