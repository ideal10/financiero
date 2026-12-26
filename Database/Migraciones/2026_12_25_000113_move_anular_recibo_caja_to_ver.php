<?php
/**
 * Elimina del menú "Anular Recibo de Caja": ahora se anula desde Ver, en
 * Recibo de Caja, con el permiso de eliminar. Lo recibe quien podía abrir la
 * opción eliminada, y nadie más (App\Navigation\RetiredOptions).
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Solo datos: los permisos se mueven y la opción se borra juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->moveActionToDelete(
            ['llave' => 'opciones.legacy.104', 'path' => 'teso-recibocaja'],
            ['llave' => 'opciones.legacy.105', 'path' => 'teso-anularecibocaja'],
        );
    }

    public function down(){}
};
