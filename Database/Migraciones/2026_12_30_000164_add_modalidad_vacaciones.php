<?php
/**
 * Lo que hace falta para calcular las vacaciones y sus primas
 * (Modules\GestionHumana\Prestacion, docs/es/gestion-humana/prestaciones.md):
 *
 * - `hum_vacaciones`: si se disfrutan o se compensan en dinero, y cuántos periodos se pagan.
 *   Las que ya existen quedan como disfrutadas, de un periodo.
 * - `admfiscales`: los días de la bonificación especial de recreación de cada año. Los de
 *   2026 son los del Decreto 312 de 2026; los de otro año los escribe la entidad.
 *
 * Volver a correrla no cambia lo que la entidad haya corregido.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_vacaciones
            ADD COLUMN IF NOT EXISTS modalidad VARCHAR(12) NOT NULL DEFAULT 'disfrutadas' COMMENT 'Modules\\\\GestionHumana\\\\Vacacion\\\\Modalidad',
            ADD COLUMN IF NOT EXISTS periodos TINYINT NOT NULL DEFAULT 1 COMMENT 'Años de servicio que se pagan; 0 si son los días que faltaban de unas interrumpidas'", []);
        $nueva = empty($this->con->select("SHOW COLUMNS FROM admfiscales LIKE 'dias_recreacion'", []));
        $this->con->update("ALTER TABLE admfiscales ADD COLUMN IF NOT EXISTS dias_recreacion TINYINT NOT NULL DEFAULT 0 COMMENT 'Días de sueldo por cada periodo de vacaciones'", []);
        if ($nueva) {
            $this->con->update("UPDATE admfiscales SET dias_recreacion = 3 WHERE vigencia = '2026'", []);
        }
    }

    public function down(){}
};
