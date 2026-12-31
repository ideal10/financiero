<?php
/**
 * Crea `ams_salidas`, los avisos que Financiero le debe a AMS: los recibos de caja
 * de predial y sus anulaciones (Modules\Tesoreria\PuenteAms\SalidasRepository).
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(\Modules\Tesoreria\PuenteAms\SalidasRepository::CREATE_TABLE, []);
    }

    /** Se queda: son avisos que AMS puede no haber recibido. */
    public function down(){}
};
