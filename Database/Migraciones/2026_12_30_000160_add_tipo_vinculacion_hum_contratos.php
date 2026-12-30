<?php
/**
 * Qué clase de servidor es cada contrato (Modules\GestionHumana\Contrato\TipoVinculacion):
 * de eso dependen sus prestaciones (docs/es/gestion-humana/contratos.md).
 *
 * Los contratos que ya existen quedan por definir: solo la entidad sabe qué es cada
 * uno. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_contratos
            ADD COLUMN IF NOT EXISTS tipo_vinculacion VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'Clase de servidor; vacío por definir'", []);
    }

    public function down(){}
};
