<?php
/**
 * Oculta las opciones de menú sin llave de las páginas de Presupuesto que se
 * borraron: la adición, la reducción y el traslado CCPET (reemplazados por la
 * modificación a la programación presupuestal, a la que redirigen) y el
 * desbloqueo de actos administrativos y los tipos de norma de cuentas y de
 * ingresos, que no tienen reemplazo. Solo las oculta: sus permisos no pasan a
 * otra opción. Las opciones con llave las oculta Variables.php (estado 0).
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página borrada (sin .php) => null: solo se oculta. */
    private const REPLACEMENTS = [
        'ccp-adicion' => null,
        'ccp-buscarAdicion' => null,
        'ccp-reduccion-vue' => null,
        'ccp-buscarReduccion-vue' => null,
        'ccp-traslados-vue' => null,
        'ccp-buscarTraslados-vue' => null,
        'ccp-desbacuerdos' => null,
        'presu-desbacuerdos' => null,
        'ccp-normasbuscar' => null,
        'ccp-normasagregar' => null,
        'ccp-normaseditar' => null,
        'ccp-cuentasingresostiponorma' => null,
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
