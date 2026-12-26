<?php
/**
 * Oculta las opciones sin llave que todavía abren la página borrada
 * ccp-visualizarclasificadorpresupuestal.php y pasa sus permisos a
 * "Clasificadores presupuestales", que ahora abre
 * presupuesto/herramientas/clasificadores/menu (App\Navigation\RetiredOptions).
 * Las que tienen llave no se tocan: Variables.php les pone la ruta nueva.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página borrada (sin .php) => llave de la opción que la reemplaza. */
    private const REPLACEMENTS = [
        'ccp-visualizarclasificadorpresupuestal' => 'opciones.legacy.382',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
