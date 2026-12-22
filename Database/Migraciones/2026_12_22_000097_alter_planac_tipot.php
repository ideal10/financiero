<?php
/**
 * Tareas (Modules\Mipg\Tareas) y Atención al Ciudadano comparten tablas y se
 * distinguen por `tipot`. En las bases donde era un número las dos quedaban en
 * 0; aquí pasa a ser RA o TR, según el tipo de la radicación. También amplía
 * los textos del responsable y crea la tabla de sus archivos donde faltaba.
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        (new \Modules\Mipg\AtencionCiudadano\EsquemaRadicacion($this->con))->upgrade();
    }

    /* No se revierte: volver al número borraría la diferencia entre las dos. */
    public function down(){}
};
