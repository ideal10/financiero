<?php
/**
 * Las horas mensuales pasan a ser un valor de cada año (Variables generales), y cada
 * preliquidación guarda las suyas. Antes había unas solas, las escogidas en
 * Parámetros de nómina: cambiarlas cambiaba también el valor de la hora de las
 * preliquidaciones anteriores. Las que había escogidas quedan en todos los años y
 * preliquidaciones que ya existen.
 *
 * Volver a correrla no cambia lo que ya tiene horas.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        foreach (['admfiscales', 'hum_novedadespagos_cab'] as $tabla) {
            $this->con->update("ALTER TABLE {$tabla} ADD COLUMN IF NOT EXISTS horas_mensuales SMALLINT NOT NULL DEFAULT 0", []);
            $this->con->update(
                "UPDATE {$tabla} SET horas_mensuales = COALESCE((
                    SELECT h.valor FROM hum_horas_mesuales h INNER JOIN humparametrosliquida p ON p.horas_mensuales = h.id ORDER BY p.id LIMIT 1
                ), 0) WHERE horas_mensuales = 0",
                []
            );
        }
    }

    public function down(){}
};
