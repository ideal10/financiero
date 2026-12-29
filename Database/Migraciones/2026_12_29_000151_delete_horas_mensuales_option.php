<?php
/**
 * Elimina del menú de Parametrización la opción "Horas mensuales", con sus permisos y
 * favoritos (App\Navigation\RetiredOptions::delete): ahora van por año en Variables
 * generales.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['llave' => 'opciones.legacy.439'],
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
