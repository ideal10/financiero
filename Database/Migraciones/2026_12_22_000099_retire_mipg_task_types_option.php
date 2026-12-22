<?php
/**
 * Hides the key-less menu options that still open the deleted page of
 * Parametrización › MIPG › Tipos de Tareas and gives their role grants to
 * the option that opens the new screen (App\Navigation\RetiredOptions). The
 * option with a llave is not touched: Variables.php points it at the new
 * route.
 *
 * Running it again changes nothing.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Deleted page (without .php) => llave of the option that replaced it. */
    private const REPLACEMENTS = ['plan-tipotareabuscar' => 'opciones.legacy.456'];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
