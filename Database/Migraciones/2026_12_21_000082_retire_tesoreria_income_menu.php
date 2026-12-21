<?php
/**
 * Hides the key-less menu options that still open the deleted
 * teso-menuIngresos.php and gives their role grants to "Menu de Ingresos",
 * which now opens tesoreria/ingresos/menu (App\Navigation\RetiredOptions).
 * Options with a llave are not touched: Variables.php points them at the new
 * route.
 *
 * Running it again changes nothing.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Deleted page (without .php) => llave of the option that replaced it, or null to only hide. */
    private const REPLACEMENTS = [
        'teso-menuIngresos' => 'opciones.legacy.86',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
