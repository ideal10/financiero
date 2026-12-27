<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\PermissionMenuRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class PermissionMenuRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_the_menu_rows_of_the_role_as_strings_in_menu_order(): void
    {
        $con = $this->throwawayDatabase();
        $this->createMenuTables($con);

        $rows = (new PermissionMenuRepository($this->throwawayConnection()))->rows('3');

        $this->assertSame(
            [['id' => '2', 'nombre' => 'Contabilidad', 'img' => null, 'descripcion' => '', 'ruta_temp' => 'cont-principal.php'],
             ['id' => '1', 'nombre' => 'Tesorería', 'img' => 'modulo_teso.webp', 'descripcion' => '', 'ruta_temp' => 'teso-principal.php']],
            $rows['modules']
        );
        $this->assertSame(['1'], $rows['modulesWithRole']);
        $this->assertSame(['21', '11', '12'], array_column($rows['levels'], 'id'));
        $this->assertSame(['id', 'id_modulo', 'nombre', 'orden'], array_keys($rows['levels'][0]));
        $this->assertSame([['nivel_id' => '11', 'usuario_id' => '7', 'r' => '1', 'w' => '0', 'u' => '0', 'd' => '0'], ['nivel_id' => '11', 'usuario_id' => '0', 'r' => '1', 'w' => '1', 'u' => '1', 'd' => '1']], $rows['levelPermissions']);
        $this->assertSame([['id' => '101', 'nombre' => 'Pagos', 'menu_principal' => '11', 'modulo' => '1', 'orden' => '2']], $rows['sections']);
        $this->assertSame(['seccion_id' => '101', 'usuario_id' => '0', 'r' => '1', 'w' => '0', 'u' => '0', 'd' => '0'], $rows['sectionPermissions'][0]);
        $this->assertSame(['103', '102'], array_column($rows['options'], 'id'));
        $this->assertSame(['id_opcion', 'nom_opcion', 'ruta_opcion', 'niv_opcion', 'modulo', 'orden_sub_menu', 'menu_principal', 'estado', 'tipo', 'orden', 'nombre', 'ruta', 'id'], array_keys($rows['options'][0]));
        $this->assertSame(['102'], array_column($rows['optionPermissions'], 'id_opcion'));
    }

    private function createMenuTables(mysqli $con): void
    {
        $con->query('CREATE TABLE modulos (id_modulo INT, nombre VARCHAR(50), libre VARCHAR(300), estado VARCHAR(1), id INT PRIMARY KEY AUTO_INCREMENT, img VARCHAR(200), descripcion TEXT)');
        $con->query("INSERT INTO modulos (id_modulo, nombre, libre, estado, img, descripcion) VALUES (1, 'Tesorería', 'teso-principal.php', '1', 'modulo_teso.webp', ''), (2, 'Contabilidad', 'cont-principal.php', '1', NULL, ''), (3, 'Retirado', 'x.php', '0', NULL, '')");
        $con->query('CREATE TABLE modulo_rol (id INT PRIMARY KEY AUTO_INCREMENT, id_modulo INT, id_rol INT, usuario_id INT, r TINYINT(1), w TINYINT(1), u TINYINT(1), d TINYINT(1))');
        $con->query('INSERT INTO modulo_rol (id_modulo, id_rol, usuario_id, r, w, u, d) VALUES (1, 3, 0, 1, 1, 1, 1), (1, 3, 7, 1, 0, 0, 0), (2, 4, 0, 1, 1, 1, 1)');
        $con->query('CREATE TABLE niveles (id INT PRIMARY KEY AUTO_INCREMENT, id_nivel INT, id_modulo INT, nombre VARCHAR(50), estado VARCHAR(1), orden TINYINT)');
        $con->query("INSERT INTO niveles (id_nivel, id_modulo, nombre, estado, orden) VALUES (12, 1, 'Informes', 'S', 2), (11, 1, 'Procesos', '1', 1), (21, 2, 'Procesos', '1', 1), (13, 1, 'Oculto', '0', 3)");
        $con->query('CREATE TABLE modulos_niveles_permisos (id INT PRIMARY KEY AUTO_INCREMENT, rol_id INT, usuario_id INT, nivel_id INT, r TINYINT(1), w TINYINT(1), u TINYINT(1), d TINYINT(1))');
        $con->query('INSERT INTO modulos_niveles_permisos (rol_id, usuario_id, nivel_id, r, w, u, d) VALUES (3, 7, 11, 1, 0, 0, 0), (4, 0, 11, 0, 0, 0, 0), (3, 0, 11, 1, 1, 1, 1)');
        $con->query('CREATE TABLE opciones (id_opcion INT PRIMARY KEY AUTO_INCREMENT, nom_opcion VARCHAR(255), ruta_opcion VARCHAR(100), niv_opcion INT, modulo INT, orden_sub_menu INT, menu_principal INT, estado TINYINT, tipo TINYINT, orden INT)');
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, niv_opcion, modulo, orden_sub_menu, menu_principal, estado, tipo, orden) VALUES (101, 'Pagos', '', 0, 1, 0, 11, 1, 2, 2), (102, 'Orden de pago', 'teso-egreso.php', 11, 1, 101, 0, 1, 1, 1), (103, 'Ingreso', 'teso-ingreso.php', 11, 1, 0, 0, 1, 1, 1), (104, 'Inactiva', 'x.php', 11, 1, 0, 0, 0, 1, 3)");
        $con->query('CREATE TABLE modulos_secciones_permisos (id INT PRIMARY KEY AUTO_INCREMENT, rol_id INT, usuario_id INT, seccion_id INT, r TINYINT(1), w TINYINT(1), u TINYINT(1), d TINYINT(1))');
        $con->query('INSERT INTO modulos_secciones_permisos (rol_id, usuario_id, seccion_id, r, w, u, d) VALUES (3, 0, 101, 1, 0, 0, 0), (4, 0, 101, 1, 1, 1, 1)');
        $con->query('CREATE TABLE rol_priv (id_rolpriv INT PRIMARY KEY AUTO_INCREMENT, id_rol INT, id_opcion INT, usuario_id INT, r TINYINT(1), w TINYINT(1), u TINYINT(1), d TINYINT(1))');
        $con->query('INSERT INTO rol_priv (id_rol, id_opcion, usuario_id, r, w, u, d) VALUES (3, 102, 0, 1, 1, 0, 0), (4, 103, 0, 1, 1, 1, 1)');
    }
}
