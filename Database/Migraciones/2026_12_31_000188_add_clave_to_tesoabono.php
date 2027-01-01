<?php
/**
 * El abono guarda la clave de la pantalla que lo hizo
 * (Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredialRecorder): si se guarda
 * dos veces, es el mismo. Los de antes quedan sin clave.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        if (! $this->schema->tableExists('tesoabono')) {
            return;
        }
        foreach (\Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredialRecorder::COLUMNS as $column => $type) {
            $this->schema->addColumnIfNotExists('tesoabono', $column, $type);
        }
    }

    public function down(){}
};
