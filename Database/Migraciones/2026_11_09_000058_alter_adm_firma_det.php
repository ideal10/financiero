<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->schema->addColumnIfNotExists('adm_firma_det', 'cargo', "VARCHAR(200) NOT NULL DEFAULT ''");
    }

    public function down(){
        $this->schema->dropColumnIfExists('adm_firma_det', 'cargo');
    }
};
