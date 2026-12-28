<?php
/**
 * "Notas Bancarias" pasó de Parametrización a Tesorería › Recursos. La opción
 * (llave opciones.legacy.495) conserva sus permisos: el menú la mueve al iniciar
 * sesión. Aquí se elimina la copia inactiva que ya había en Recursos
 * (opciones.legacy.91) y las filas sin llave que abrían las páginas eliminadas,
 * cuyos permisos pasan a la que queda (App\Navigation\RetiredOptions::delete).
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const REPLACEMENT = 'opciones.legacy.495';

    private const OPTIONS = [
        ['llave' => 'opciones.legacy.91'],
        ['path' => 'teso-buscagastosbancarios', 'replacement' => self::REPLACEMENT],
        ['path' => 'teso-gastosbancarios', 'replacement' => self::REPLACEMENT],
        ['path' => 'teso-notasBancariasBuscar', 'replacement' => self::REPLACEMENT],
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
