<?php
/**
 * Lo que se escogió para calcular la retención en la fuente de cada empleado y la
 * cuenta línea por línea, para verla igual después de liquidar. Las guardadas
 * antes quedan sin cálculo (valor_calculado y pasos vacíos).
 *
 * `cc` es el número de la retención y solo le cabían dos cifras: desde la 100 se
 * habría cortado y mezclado con otra.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_retencionesfun
            MODIFY COLUMN cc VARCHAR(11) NOT NULL,
            ADD COLUMN IF NOT EXISTS procedimiento TINYINT NULL COMMENT '1 o 2; vacío en las anteriores',
            ADD COLUMN IF NOT EXISTS vivienda DOUBLE NOT NULL DEFAULT 0 COMMENT 'Intereses de vivienda del mes',
            ADD COLUMN IF NOT EXISTS medicina DOUBLE NOT NULL DEFAULT 0 COMMENT 'Medicina prepagada del mes',
            ADD COLUMN IF NOT EXISTS valor_calculado DOUBLE NULL COMMENT 'La que dio el sistema; valorretencion es la que se descuenta',
            ADD COLUMN IF NOT EXISTS base DOUBLE NULL COMMENT 'Base de retención',
            ADD COLUMN IF NOT EXISTS pasos LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT 'La cuenta línea por línea, en JSON'", []);
    }

    public function down(){}
};
