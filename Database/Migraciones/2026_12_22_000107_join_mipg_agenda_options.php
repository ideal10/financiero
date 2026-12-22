<?php
/**
 * Herramientas MIPG › Procesos vuelve a mostrar la agenda: la opción "Agenda
 * Spid" (257), oculta, que Variables.php renombra "Agenda" y apunta a
 * mipg/procesos/agenda. Recibe los permisos y los favoritos de la "Agenda
 * Spid" de Planeación (280), que sigue oculta. Las opciones sin llave que
 * todavía abren las páginas eliminadas también se ocultan y le pasan sus
 * permisos (App\Navigation\RetiredOptions).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Deleted page (without .php) => llave of the option that replaced it. */
    private const REPLACEMENTS = [
        'plan-agenda' => 'opciones.legacy.257',
        'plan-agendabusca' => 'opciones.legacy.257',
    ];

    public function up(){
        $options = new \App\Navigation\RetiredOptions($this->con);
        $options->join(
            ['llave' => 'opciones.legacy.257', 'path' => 'plan-agenda'],
            ['llave' => 'opciones.legacy.280', 'path' => 'plan-agenda'],
        );
        $options->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
