<?php
/**
 * Oculta las opciones del menú sin llave que todavía abren
 * teso-buscaingresosVentas.php, que se eliminó, y pasa sus permisos a "Menu de
 * Ingresos", desde donde se abre la pantalla nueva
 * (App\Navigation\RetiredOptions). Las opciones con llave no se tocan.
 *
 * Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página eliminada (sin .php) => llave de la opción que la reemplaza. */
    private const REPLACEMENTS = [
        'teso-buscaingresosVentas' => 'opciones.legacy.86',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
