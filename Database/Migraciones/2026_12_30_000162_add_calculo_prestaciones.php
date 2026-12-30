<?php
/**
 * Lo que hace falta para calcular la bonificación y la prima de servicios
 * (Modules\GestionHumana\Prestacion, docs/es/gestion-humana/prestaciones.md):
 *
 * - `admfiscales`: el tope y los porcentajes de la bonificación de cada año. Los de 2026
 *   son los del Decreto 320 de 2026; los de otro año los escribe la entidad.
 * - `hum_novedadespagos`: lo que calculó el sistema, la cuenta y por qué se pagó otro
 *   valor. Los pagos que ya existen quedan sin cálculo.
 *
 * Volver a correrla no cambia lo que la entidad haya corregido.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $nueva = empty($this->con->select("SHOW COLUMNS FROM admfiscales LIKE 'tope_bonificacion'", []));
        $this->con->update("ALTER TABLE admfiscales
            ADD COLUMN IF NOT EXISTS tope_bonificacion DOUBLE NOT NULL DEFAULT 0 COMMENT 'Remuneración hasta la que rige bonificacion_menor',
            ADD COLUMN IF NOT EXISTS bonificacion_menor DOUBLE NOT NULL DEFAULT 0 COMMENT 'Porcentaje hasta el tope',
            ADD COLUMN IF NOT EXISTS bonificacion_mayor DOUBLE NOT NULL DEFAULT 0 COMMENT 'Porcentaje desde el tope'", []);
        if ($nueva) {
            $this->con->update("UPDATE admfiscales SET tope_bonificacion = 2968262, bonificacion_menor = 53, bonificacion_mayor = 38 WHERE vigencia = '2026'", []);
        }
        $this->con->update("ALTER TABLE hum_novedadespagos
            ADD COLUMN IF NOT EXISTS valor_calculado DOUBLE NULL COMMENT 'El que dio el sistema; valord es el que se paga',
            ADD COLUMN IF NOT EXISTS calculo VARCHAR(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT 'La cuenta, en palabras',
            ADD COLUMN IF NOT EXISTS motivo VARCHAR(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT 'Por qué se paga otro valor'", []);
    }

    public function down(){}
};
