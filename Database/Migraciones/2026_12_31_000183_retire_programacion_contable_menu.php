<?php
/**
 * Oculta las opciones sin llave que abren las páginas borradas de Programación
 * contable (App\Navigation\RetiredOptions). La del menú pasa sus permisos a la
 * que la reemplaza. Las que abrían una sola parte no los pasan: la pantalla
 * nueva tiene un solo permiso para todas, y darlo ampliaría lo que cada quien
 * puede cambiar; quién la usa se decide en Roles.
 *
 * No borra ninguna tabla. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página borrada (sin .php) => llave de la que la reemplaza, o ninguna. */
    private const REPLACEMENTS = [
        'cont-programacioncontable' => 'opciones.legacy.420',
        'teso-concecontables' => null,
        'hum-concecontables' => null,
        'inve-concecontables' => null,
        'inve-destinoSalidas' => null,
        'acti-concecontables' => null,
        'cont-menuTransitoConceptos' => null,
        'cont-menupresupuesto' => null,
        'cont-menuFuncionamiento' => null,
        'cont-menuServicio' => null,
        'cont-menuInversion' => null,
        'cont-menuComercio' => null,
        'cont-cuentasectores' => null,
        'cont-programacion-contable-ccpet' => null,
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
