<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->schema->addColumnIfNotExists('tesopagoterceros', 'diferencia', 'DOUBLE PRECISION NOT NULL DEFAULT 0');
    }

    public function down(){
        $this->schema->dropColumnIfExists('tesopagoterceros', 'diferencia');
    }
};
