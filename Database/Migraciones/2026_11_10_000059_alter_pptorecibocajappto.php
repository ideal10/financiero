<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'fuente', "VARCHAR(30) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'productoservicio', "VARCHAR(30) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'seccion_presupuestal', "VARCHAR(2) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'medio_pago', "VARCHAR(3) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'vigencia_gasto', "VARCHAR(30) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'ingreso', "VARCHAR(20) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptorecibocajappto', 'tipo', "VARCHAR(10) NOT NULL DEFAULT ''");

        $this->schema->addColumnIfNotExists('pptonotasbanppto', 'rp', "VARCHAR(10) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptonotasbanppto', 'fuente', "VARCHAR(50) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptonotasbanppto', 'condigo', "VARCHAR(2) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptonotasbanppto', 'seccion_presupuestal', "VARCHAR(3) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptonotasbanppto', 'medio_pago', "VARCHAR(3) NOT NULL DEFAULT ''");
        $this->schema->addColumnIfNotExists('pptonotasbanppto', 'vigencia_gasto', "VARCHAR(2) NOT NULL DEFAULT ''");
    }

    public function down(){}
};
