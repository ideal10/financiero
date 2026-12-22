<?php
/**
 * Hides the key-less menu options that still open the deleted pages of
 * Parametrización › MIPG (Archivo Anexo, Áreas, Cargos Administrativos and
 * Asignación de Cargos) and gives their role grants to the option that
 * opens the new screen (App\Navigation\RetiredOptions). Options with a llave
 * are not touched: Variables.php points them at the new routes.
 *
 * Running it again changes nothing.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Deleted page (without .php) => llave of the option that replaced it. */
    private const REPLACEMENTS = [
        'meci-buscaanexos' => 'opciones.legacy.444',
        'mipg-areas_buscar' => 'opciones.legacy.453',
        'mipg-asignarCargosBuscar' => 'opciones.legacy.443',
        'mipg-cargosAdmBuscar' => 'opciones.legacy.442',
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
