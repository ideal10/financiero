<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/**
 * El inventario permanente está desactivado: ni el menú ni las rutas lo abren.
 */
final class InventarioMenuTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    private const string MIGRACION = '2026_12_31_000184_delete_inventario_permanente_menu';

    public function test_borra_sus_opciones_y_menus_y_deja_las_de_antes_con_sus_permisos(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE niveles (id_nivel INT PRIMARY KEY, llave VARCHAR(100))');
        $con->query('CREATE TABLE opciones (id_opcion INT PRIMARY KEY, llave VARCHAR(100), estado INT, tipo INT DEFAULT 1)');
        $con->query('CREATE TABLE rol_priv (id_rol INT, id_opcion INT)');
        $con->query('CREATE TABLE opciones_favoritas (id_usuario INT, id_opcion INT)');
        $con->query("INSERT INTO niveles VALUES (1, 'menus.legacy.1'), (99, 'menus.inventario.1'), (100, 'menus.inventario.2')");
        foreach (range(1, 8) as $numero) {
            $con->query("INSERT INTO opciones (id_opcion, llave, estado) VALUES ({$numero}, 'opciones.inventario.{$numero}', 1)");
        }
        $con->query("INSERT INTO opciones (id_opcion, llave, estado) VALUES (20, 'opciones.legacy.212', 1), (21, 'opciones.legacy.197', 0)");
        $con->query('INSERT INTO rol_priv VALUES (3, 1), (3, 8), (3, 20), (3, 21)');
        $con->query('INSERT INTO opciones_favoritas VALUES (7, 5), (7, 20)');

        foreach (['la primera vez', 'otra vez'] as $vez) {
            $this->migrate($con, self::MIGRACION);

            $this->assertSame(['menus.legacy.1'], array_column($con->query('SELECT llave FROM niveles')->fetch_all(MYSQLI_ASSOC), 'llave'), $vez);
            $this->assertSame(['opciones.legacy.212', 'opciones.legacy.197'], array_column($con->query('SELECT llave FROM opciones ORDER BY id_opcion')->fetch_all(MYSQLI_ASSOC), 'llave'), $vez);
            $this->assertEquals([20, 21], array_column($con->query('SELECT id_opcion FROM rol_priv ORDER BY id_opcion')->fetch_all(MYSQLI_ASSOC), 'id_opcion'), $vez);
            $this->assertEquals([20], array_column($con->query('SELECT id_opcion FROM opciones_favoritas')->fetch_all(MYSQLI_ASSOC), 'id_opcion'), $vez);
        }
    }

    public function test_ni_el_menu_ni_las_rutas_lo_abren(): void
    {
        $root = dirname(__DIR__, 3);
        foreach (['Librerias/services/Navegacion/Utiles/Variables.php', 'routes/almacen.php', 'routes/parametrizacion.php'] as $archivo) {
            $this->assertDoesNotMatchRegularExpression('#(opciones|menus)\.inventario\.|almacen/inventario/|almacen/inventario-|Almacen\\\\Inventario\\\\#', (string) file_get_contents("{$root}/{$archivo}"), $archivo);
        }
    }
}
