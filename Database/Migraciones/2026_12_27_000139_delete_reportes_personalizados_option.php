<?php
/**
 * Elimina del menú de Tesorería la opción "Reportes Personalizados", con sus
 * permisos y favoritos (App\Navigation\RetiredOptions::delete). La página
 * teso-reportespersonalizados.php queda, sin menú.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['llave' => 'opciones.legacy.187'],
        ['path' => 'teso-reportespersonalizados'],
    ];

    /** Solo datos: los permisos y la opción se borran juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->delete(self::OPTIONS);
    }

    public function down(){}
};
