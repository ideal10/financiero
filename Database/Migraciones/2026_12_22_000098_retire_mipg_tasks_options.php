<?php
/**
 * Herramientas MIPG › Procesos queda con una sola opción de tareas, "Tareas":
 * la de gestión (254), que Variables.php renombra y apunta a la bandeja.
 * Recibe los permisos y los favoritos de "Asignar Tarea" (256), que se
 * oculta. Las opciones sin llave que todavía abren las páginas eliminadas
 * también se ocultan y le pasan sus permisos (App\Navigation\RetiredOptions).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Deleted page (without .php) => llave of the option that replaced it. */
    private const REPLACEMENTS = [
        'plan-actareasbusca' => 'opciones.legacy.254',
        'plan-tareaasignar' => 'opciones.legacy.254',
    ];

    public function up(){
        $options = new \App\Navigation\RetiredOptions($this->con);
        $options->join(
            ['llave' => 'opciones.legacy.254', 'path' => 'plan-actareasbusca'],
            ['llave' => 'opciones.legacy.256', 'path' => 'plan-tareaasignar'],
        );
        $options->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
