<?php
/**
 * Quita `hum_vacaciones.periodos` de donde alcanzó a crearse: los años de trabajo que se
 * pagan salen de las fechas (Modules\GestionHumana\Vacacion\Vacacion::anios()).
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_vacaciones DROP COLUMN IF EXISTS periodos", []);
    }

    public function down(){}
};
