<?php
/**
 * Oculta las opciones sin llave que abrían las páginas eliminadas de Informes
 * > Contabilidad ("Consolidar CHIP" y las que haya con otro nombre) y pasa
 * sus permisos a la opción que las reemplaza (App\Navigation\RetiredOptions).
 *
 * Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página eliminada (sin .php) => llave de la opción que la reemplaza. */
    private const REPLACEMENTS = [
        'cont-parametrosexogena' => 'opciones.legacy.398',
        'cont-gestioninformecgr' => 'opciones.legacy.399',
        'cont-contraloriadpto' => 'opciones.legacy.400',
        'teso-gestionexogena' => 'opciones.legacy.401',
        'teso-formatoexogena' => 'opciones.legacy.401',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
