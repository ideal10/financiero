<?php
/**
 * De qué es cada variable de descuento: L libranza, E embargo, O otro. De eso
 * depende si se revisa el límite del 50 % (docs/es/gestion-humana/descuentos.md).
 *
 * Solo clasifica las que lo dicen en el nombre; las demás quedan sin definir, sin
 * límite, hasta que la entidad las clasifique. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE humvariablesretenciones
            ADD COLUMN IF NOT EXISTS clase VARCHAR(1) NOT NULL DEFAULT '' COMMENT 'L libranza, E embargo, O otro; vacío sin definir'", []);
        $this->con->update("UPDATE humvariablesretenciones SET clase = CASE WHEN nombre LIKE '%EMBARGO%' THEN 'E' ELSE 'L' END
            WHERE clase = '' AND (nombre LIKE '%EMBARGO%' OR nombre LIKE '%LIBRANZA%')", []);
    }

    public function down(){}
};
