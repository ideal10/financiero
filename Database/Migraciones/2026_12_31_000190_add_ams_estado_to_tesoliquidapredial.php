<?php
/**
 * La copia de un documento de predial guarda el estado que AMS le dio por última
 * vez (Modules\Tesoreria\PuenteAms\CopiaEnviada): si lo anuló mientras su recibo
 * de caja iba en camino, al anular el recibo la copia queda anulada y no abierta.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->schema->addColumnIfNotExists('tesoliquidapredial', 'ams_estado', \Modules\Tesoreria\PuenteAms\CopiaLiquidacion::COLUMNS['ams_estado']);
    }

    public function down(){}
};
