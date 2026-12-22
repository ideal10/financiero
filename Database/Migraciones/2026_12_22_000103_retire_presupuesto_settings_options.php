<?php

/**
 * Oculta las opciones de menú sin llave de Parametrización › Presupuesto que
 * se borraron: Datos Básicos, Orden presupuestal, Tipo Movimiento y Unidad
 * Ejecutora. No tienen reemplazo: sus permisos no pasan a otra opción. Las
 * tablas que editaban se conservan, porque otras pantallas las leen. Las
 * opciones con llave las oculta Variables.php (estado 0).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class ($con) extends Migration {
    /** Página borrada (sin .php) => null: solo se oculta. */
    private const REPLACEMENTS = [
        'presu-datosbasicos' => null,
        'ccp-ordenpresupuestal' => null,
        'ccp-tipomovdocumentosbuscar' => null,
        'ccp-buscauniejecutora' => null,
        'presu-buscauniejecutora' => null,
    ];

    public function up()
    {
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down()
    {
    }
};
