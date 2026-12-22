<?php
/**
 * Oculta la "Agenda Ideal" de Herramientas MIPG › Procesos, una opción sin
 * llave que repetía "Agenda" (257): la migración 000107 no la reconoció
 * porque su ruta lleva parámetros. Sus permisos pasan a "Agenda"
 * (App\Navigation\RetiredOptions).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Path of the option, as saved => llave of the option that replaced it. */
    private const REPLACEMENTS = [
        'plan-agenda?pagini=plan-principal' => 'opciones.legacy.257',
        'plan-agenda.php?pagini=plan-principal' => 'opciones.legacy.257',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
