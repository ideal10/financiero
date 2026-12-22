<?php

/**
 * Oculta las opciones de menú sin llave de los reportes de Presupuesto que se
 * borraron: los registros presupuestales por contrato y los de gastos de
 * inversión (por sector, y por código indicador y meta PDM). No tienen
 * reemplazo: sus permisos no pasan a otra opción. Las opciones con llave las
 * oculta Variables.php (estado 0).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class ($con) extends Migration {
    /** Página borrada (sin .php) => null: solo se oculta. */
    private const REPLACEMENTS = [
        'ccp-buscarContratos' => null,
        'ccp-reportegastosinversion' => null,
        'ccp-reportegastosinversionsector' => null,
        'ccp-reportegastosinversionprogramatico' => null,
    ];

    public function up()
    {
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down()
    {
    }
};
