<?php
/**
 * Elimina de Tesorería > Herramientas la opción "Recibos de Caja Masivos", con
 * sus permisos y favoritos (App\Navigation\RetiredOptions::delete). Abría la
 * lista de archivos planos del banco, cuyo detalle ya no existe.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['llave' => 'opciones.legacy.166'],
        // En una base que no ha sincronizado el menú todavía no tiene llave.
        ['path' => 'teso-planosbusca'],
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
