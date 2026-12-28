<?php
/**
 * "Medios de Pago" y "Cuentas Bancarias" de Parametrización › Tesorería (llaves
 * opciones.legacy.493 y 494) conservan sus permisos: el menú les cambia la ruta
 * al iniciar sesión. Aquí se eliminan las copias inactivas que había en
 * Tesorería › Recursos (88 y 93) y las filas sin llave que abrían las páginas
 * eliminadas, cuyos permisos pasan a la que queda
 * (App\Navigation\RetiredOptions::delete).
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const MEDIOS = 'opciones.legacy.493';

    private const CUENTAS = 'opciones.legacy.494';

    private const OPTIONS = [
        ['llave' => 'opciones.legacy.88'],
        ['llave' => 'opciones.legacy.93'],
        ['path' => 'teso-mediosdepagonew', 'replacement' => self::MEDIOS],
        ['path' => 'teso-mediosdepagonewbuscar', 'replacement' => self::MEDIOS],
        ['path' => 'teso-buscamediosdepago', 'replacement' => self::MEDIOS],
        ['path' => 'teso-cuentas-bancarias-buscar', 'replacement' => self::CUENTAS],
        ['path' => 'teso-buscacuentasbancos', 'replacement' => self::CUENTAS],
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
