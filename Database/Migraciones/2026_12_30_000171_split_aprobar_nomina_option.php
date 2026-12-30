<?php
/**
 * "Aprobar nómina" pasa a ser una opción del menú, con permisos propios. Cada rol y
 * usuario empieza con los que tenía en "Menu Nomina", que hasta ahora daba los dos.
 * Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Solo datos: la opción y sus permisos se crean juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        (new \App\Navigation\SplitOption($this->con))->split(
            ['llave' => 'opciones.legacy.77', 'path' => 'gestion-humana/procesos/nomina/menu'],
            ['llave' => 'opciones.aprobarNomina.1', 'path' => 'gestion-humana/procesos/nomina/aprobar/buscar', 'name' => 'Aprobar nómina'],
        );
    }

    public function down(){}
};
