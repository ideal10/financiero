<?php
/**
 * Borra del menú el inventario permanente de Almacén, desactivado por ahora:
 * sus ocho opciones, con sus permisos y favoritos, y los dos menús.
 *
 * Las opciones de antes que estaban ocultas, o en "Inventario anterior", las
 * devuelve a su sitio la sincronización con Variables.php, que corre después
 * en el mismo inicio de sesión.
 *
 * No toca las tablas inventario_* de las entidades que las alcanzaron a crear.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPCIONES = [
        ['llave' => 'opciones.inventario.1'],
        ['llave' => 'opciones.inventario.2'],
        ['llave' => 'opciones.inventario.3'],
        ['llave' => 'opciones.inventario.4'],
        ['llave' => 'opciones.inventario.5'],
        ['llave' => 'opciones.inventario.6'],
        ['llave' => 'opciones.inventario.7'],
        ['llave' => 'opciones.inventario.8'],
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->delete(self::OPCIONES);
        $this->con->update('DELETE FROM niveles WHERE llave IN (?, ?)', ['menus.inventario.1', 'menus.inventario.2']);
    }

    public function down(){}
};
