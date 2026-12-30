<?php
/**
 * Elimina del menú de Gestión Humana "Menu Nomina hasta 2024" y "Funcionarios" (que ya
 * estaba oculta), con sus permisos y favoritos: sus páginas se eliminaron. También quita
 * "Aprobar nómina", una opción aparte que no llegó a usarse: aprobar sigue dentro de Menu
 * Nomina, con su permiso.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['llave' => 'opciones.aprobarNomina.1'],
        ['llave' => 'opciones.legacy.78'],
        ['llave' => 'opciones.legacy.431'],
        ['path' => 'hum-menunomina_old'],
        ['path' => 'hum-menunomina'],
        ['path' => 'hum-funcionarios'],
        ['path' => 'hum-funcionariosbuscar'],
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
