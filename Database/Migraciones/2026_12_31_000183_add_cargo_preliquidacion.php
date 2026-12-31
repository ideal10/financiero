<?php
/**
 * El sueldo de un mes repartido por cargo (docs/es/gestion-humana/preliquidacion.md): cada
 * renglón de preliquidación dice con qué cargo se pagó, y cada encargo, si se paga la
 * diferencia salarial. En lo que ya estaba, los dos quedan sin dato.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_novedadespagos ADD COLUMN IF NOT EXISTS cargo_id INT NULL COMMENT 'planaccargos.codcargo con el que se pagó'", []);
        $this->con->update("ALTER TABLE hum_contratos_cargos ADD COLUMN IF NOT EXISTS paga_diferencia CHAR(1) NULL COMMENT 'S o N en un encargo; sin dato, no se preguntó'", []);
    }

    /** Las columnas se quedan: pueden tener datos. */
    public function down(){}
};
