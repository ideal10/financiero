<?php
/**
 * El proceso de AMS que corresponde a cada uno de `calprocesos`. Vacío: AMS
 * no ha recibido los procesos y se siguen creando y editando aquí. Con
 * valor, AMS es el dueño y esta tabla es su copia de lectura, para
 * Documentos de Calidad y el mapa de procesos (Modules\Mipg\Procesos).
 *
 * Va al final porque las pantallas viejas leen las columnas por posición.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE calprocesos
            ADD COLUMN IF NOT EXISTS ams_id CHAR(26) CHARACTER SET ascii NULL DEFAULT NULL,
            ADD UNIQUE INDEX IF NOT EXISTS calprocesos_ams_id (ams_id)", []);
    }

    // No se quita: se perdería a qué proceso de AMS corresponde cada uno.
    public function down(){}
};
