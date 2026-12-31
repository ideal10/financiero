<?php
/**
 * Oculta las opciones sin llave que abren las páginas borradas de Contratación
 * y de Parametrización > Contratación (App\Navigation\RetiredOptions). Las de
 * Contratación no pasan sus permisos: las pantallas nuevas muestran todos los
 * contratos y quién las ve se decide en Roles.
 *
 * No borra ninguna tabla. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página borrada (sin .php) => llave de la que la reemplaza: ninguna. */
    private const REPLACEMENTS = [
        'contra-buscagestioncontratos' => null,
        'contra-gestioncontratos' => null,
        'contra-informegestioncontratos' => null,
        'contra-plancomprasreporte' => null,
        'contra-modalidadanexobusca' => null,
        'contra-modalidadbusca' => null,
        'contra-clasecontratosbusca' => null,
        'contra-buscaanexos' => null,
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
