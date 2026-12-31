<?php
/**
 * La copia de un documento de predial de AMS dice cuál es allá, si es una factura
 * o una factura autorizada, su revisión y cuándo se actualizó
 * (Modules\Tesoreria\PuenteAms\CopiaLiquidacion). Las copias de antes quedan sin
 * esos datos hasta que AMS las vuelva a enviar o se abran en Recibo de caja.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        foreach (\Modules\Tesoreria\PuenteAms\CopiaLiquidacion::COLUMNS as $column => $type) {
            $this->schema->addColumnIfNotExists('tesoliquidapredial', $column, $type);
        }
    }

    public function down(){}
};
