<?php
/**
 * Elimina del menú las opciones de planeación que no se usan, con sus
 * permisos y favoritos (App\Navigation\RetiredOptions::delete):
 *
 * - "Actualizar Indicadores de resultado" y "Fuentes DANE" (o "Fuentes PPI"),
 *   cuyas páginas se borraron. Sus tablas se conservan: las leen otras
 *   pantallas antiguas.
 * - Las repetidas de Periodos de gobierno, Plan de desarrollo y Líneas
 *   estratégicas que abrían las páginas anteriores. Los permisos de las que
 *   no tienen llave pasan a la opción de Parametrización.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['llave' => 'opciones.legacy.271'],
        ['llave' => 'opciones.legacy.272'],
        ['llave' => 'opciones.legacy.459'],
        ['llave' => 'opciones.legacy.460'],
        ['path' => 'plan-cargueCatalogoIndicadores'],
        ['path' => 'plan-buscaFuentesPpi'],
        ['path' => 'para-buscaPeriodoGobiernos', 'replacement' => 'opciones.legacy.458'],
        ['path' => 'plan-buscaPdt', 'replacement' => 'opciones.legacy.461'],
        ['path' => 'plan-buscaEjeEstrategico', 'replacement' => 'opciones.legacy.462'],
    ];

    /** Solo datos: los permisos se mueven y las opciones se borran juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->delete(self::OPTIONS);
    }

    public function down(){}
};
