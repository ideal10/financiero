<?php
/**
 * Oculta las opciones sin llave que todavía abren la página borrada
 * inve-buscadestinocompra.php y pasa sus permisos a Parametrización >
 * Contabilidad > "Destino de Compra", que ahora abre
 * parametrizacion/contabilidad/destino-compra/buscar (App\Navigation\RetiredOptions).
 * Las que tienen llave no se tocan: Variables.php les pone la ruta nueva.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página borrada (sin .php) => llave de la opción que la reemplaza. */
    private const REPLACEMENTS = [
        'inve-buscadestinocompra' => 'opciones.legacy.415',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
