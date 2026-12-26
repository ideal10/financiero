<?php
/**
 * "Devolución de Comisión" estaba dos veces en el menú de Tesorería, en Pagos y
 * en Recaudo, y las dos abrían la misma pantalla. Solo queda la de Recaudo, que
 * recibe los permisos y favoritos de la otra (App\Navigation\RetiredOptions).
 * También se borran las copias ocultas que quedaban en Pagos.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const KEPT = 'opciones.legacy.117';
    private const LEGACY_PATH = 'teso-devolucion-comision-crear';

    /** Solo datos: los permisos se mueven y las opciones se borran juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        $options = new \App\Navigation\RetiredOptions($this->con);
        $options->mergeDuplicate(
            ['llave' => self::KEPT, 'path' => self::LEGACY_PATH],
            ['llave' => 'opciones.legacy.146', 'path' => self::LEGACY_PATH],
        );
        $options->delete([
            ['llave' => 'opciones.legacy.148'],
            ['llave' => 'opciones.legacy.149'],
            ['llave' => 'opciones.legacy.150'],
            ['path' => self::LEGACY_PATH, 'replacement' => self::KEPT],
        ]);
    }

    public function down(){}
};
