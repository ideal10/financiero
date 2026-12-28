<?php
/**
 * Elimina del menú de Tesorería la opción "Base Rec. Banco", con sus permisos
 * y favoritos (App\Navigation\RetiredOptions::delete). Abría teso-planos.php,
 * que ya no existe. Solo está en la base: nunca tuvo llave en Variables.php.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['path' => 'teso-planos'],
    ];

    /** Solo datos: los permisos y la opción se borran juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->delete(self::OPTIONS);
    }

    public function down(){}
};
