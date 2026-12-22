<?php

/**
 * Presupuesto > Reportes > Graficos queda con una sola opción, "Tablero
 * presupuestal": la de ingresos (377), que Variables.php renombra y apunta a
 * la pantalla nueva. Recibe los permisos y los favoritos de la de gastos
 * (378), que se oculta (App\Navigation\RetiredOptions::join()).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class ($con) extends Migration {
    public function up()
    {
        (new \App\Navigation\RetiredOptions($this->con))->join(
            ['llave' => 'opciones.legacy.377', 'path' => 'ccp-ejecuPresuIngresosGraf'],
            ['llave' => 'opciones.legacy.378', 'path' => 'ccp-ejecucionpresupuestal-inv-graf'],
        );
    }

    public function down()
    {
    }
};
