<?php
/**
 * Oculta las opciones sin llave que todavía abren las páginas borradas de
 * Parametrización > Contabilidad y pasa sus permisos a las que las reemplazan
 * (App\Navigation\RetiredOptions). Las que tienen llave no se tocan:
 * Variables.php les pone la ruta nueva.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página borrada (sin .php) => llave de la opción que la reemplaza. */
    private const REPLACEMENTS = [
        'cont-buscacentrocosto' => 'opciones.legacy.417',
        'cont-categorias' => 'opciones.legacy.418',
        'cont-buscacategorias' => 'opciones.legacy.418',
        'cont-buscatipodoc' => 'opciones.legacy.419',
        'cont-parametroscierre' => 'opciones.legacy.421',
        'cont-crearUnionCCySP' => 'opciones.legacy.422',
        'cont-parametroscierrecostos' => 'opciones.legacy.423',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
