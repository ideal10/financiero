<?php

/**
 * Oculta las opciones de menú sin llave que abren las páginas borradas de
 * Parametrización › Presupuesto › Vigencia Regalias y pasa sus permisos a la
 * opción que abre la pantalla nueva (App\Navigation\RetiredOptions). La opción
 * con llave no se toca: Variables.php la apunta a la ruta nueva.
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class ($con) extends Migration {
    /** Página borrada (sin .php) => llave de la opción que la reemplaza. */
    private const REPLACEMENTS = [
        'ccp-vigencia' => 'opciones.legacy.478',
        'ccp-buscavigencia' => 'opciones.legacy.478',
    ];

    public function up()
    {
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down()
    {
    }
};
