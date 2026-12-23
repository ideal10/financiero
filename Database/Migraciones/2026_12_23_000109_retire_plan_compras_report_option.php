<?php
/**
 * Oculta la opción sin llave "Reporte Plan de Compras", que abría
 * contra-plancomprasreporte.php, eliminada con las demás contra-plancompras*
 * (App\Navigation\RetiredOptions). La reemplaza "Catálogo de plan anual de
 * adquisiciones", pero no recibe sus permisos: allí también se edita y se
 * anula, y tener solo un reporte no debe dar ese acceso.
 *
 * Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página eliminada (sin .php) => null: solo se oculta. */
    private const REPLACEMENTS = [
        'contra-plancomprasreporte' => null,
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
