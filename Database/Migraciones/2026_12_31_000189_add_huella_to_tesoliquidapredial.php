<?php
/**
 * La copia de un documento de predial guarda la huella del último mensaje de AMS
 * (Modules\Tesoreria\PuenteAms\CopiaEnviada): con la misma revisión y otro
 * contenido, AMS está contando otra vez después de restaurar un respaldo.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->schema->addColumnIfNotExists('tesoliquidapredial', 'ams_huella', \Modules\Tesoreria\PuenteAms\CopiaLiquidacion::COLUMNS['ams_huella']);
    }

    public function down(){}
};
