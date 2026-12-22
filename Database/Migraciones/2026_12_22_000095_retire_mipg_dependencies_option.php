<?php
/**
 * Hides the key-less menu options that still open the deleted pages of
 * Parametrización › MIPG › Dependencias Entidad and gives their role grants
 * to the option that opens the new screen (App\Navigation\RetiredOptions).
 * The option with a llave is not touched: Variables.php points it at the new
 * route.
 *
 * Running it again changes nothing.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Deleted page (without .php) => llave of the option that replaced it. */
    private const REPLACEMENTS = ['mipg-dependencias_buscar' => 'opciones.legacy.441'];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
