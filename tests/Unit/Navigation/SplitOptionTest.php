<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/** "Aprobar nómina" deja de compartir el permiso de "Menu Nomina". */
final class SplitOptionTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_cada_quien_empieza_con_los_permisos_que_tenia(): void
    {
        $con = $this->menu("(855, 'Menu Nomina', 'gestion-humana/procesos/nomina/menu', 2, 2, 1, 'opciones.legacy.77')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (2, 855, '1', 0, 1, 1, 1, 1), (5, 855, '', 0, 1, 0, 0, 0), (5, 855, '', 12, 0, 0, 0, 0), (5, 9, '', 0, 1, 1, 1, 1)");

        $this->migrate($con);
        $this->migrate($con);

        $this->assertSame('Aprobar nómina|gestion-humana/procesos/nomina/aprobar/buscar|2|2|1', $this->value($con, "SELECT CONCAT_WS('|', nom_opcion, ruta_opcion, modulo, menu_principal, estado) FROM opciones WHERE llave = 'opciones.aprobarNomina.1'"));
        $this->assertSame('2:0 1111, 5:0 1000, 5:12 0000', $this->grants($con));
        $this->assertSame('3', $this->value($con, 'SELECT COUNT(*) FROM rol_priv WHERE id_opcion = 855'));
    }

    /** Cuando la entidad ya los separó, volver a correrla no se los devuelve a nadie. */
    public function test_no_cambia_los_permisos_que_ya_se_separaron(): void
    {
        $con = $this->menu("(855, 'Menu Nomina', 'gestion-humana/procesos/nomina/menu', 2, 2, 1, 'opciones.legacy.77'), (900, 'Aprobar nómina', 'gestion-humana/procesos/nomina/aprobar/buscar', 2, 2, 1, 'opciones.aprobarNomina.1')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (2, 855, '', 0, 1, 1, 1, 1), (3, 900, '', 0, 1, 1, 0, 0)");

        $this->migrate($con);

        $this->assertSame('3:0 1100', $this->grants($con));
    }

    public function test_reconoce_la_opcion_sin_llave_y_no_hace_nada_si_falta(): void
    {
        $con = $this->menu("(7, 'Menu Nomina', 'gestion-humana/procesos/nomina/menu', 2, 2, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (4, 7, '', 0, 1, 1, 1, 0)");
        $this->migrate($con);
        $this->assertSame('4:0 1110', $this->grants($con));

        $con->query('DELETE FROM opciones');
        $this->migrate($con);
        $this->assertSame('0', $this->value($con, 'SELECT COUNT(*) FROM opciones'));
    }

    public function test_el_menu_tiene_las_dos_opciones(): void
    {
        $menu = (string) file_get_contents(dirname(__DIR__, 3).'/Librerias/services/Navegacion/Utiles/Variables.php');

        foreach (['"llave"=>"opciones.legacy.77"', '"llave"=>"opciones.aprobarNomina.1"', '"ruta"=>"gestion-humana/procesos/nomina/menu"', '"ruta"=>"gestion-humana/procesos/nomina/aprobar/buscar"'] as $texto) {
            $this->assertSame(1, substr_count($menu, $texto), $texto);
        }
    }

    private function grants(mysqli $con): ?string
    {
        return $this->value($con, "SELECT GROUP_CONCAT(CONCAT(id_rol, ':', usuario_id, ' ', r, w, u, d) ORDER BY id_rol, usuario_id SEPARATOR ', ')
            FROM rol_priv p JOIN opciones o ON o.id_opcion = p.id_opcion WHERE o.llave = 'opciones.aprobarNomina.1'");
    }

    private function value(mysqli $con, string $sql): ?string
    {
        $value = $con->query($sql)->fetch_row()[0] ?? null;

        return $value === null ? null : (string) $value;
    }

    private function migrate(mysqli $con): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 3).'/Database/Migraciones/2026_12_30_000171_split_aprobar_nomina_option.php');
        $source = str_replace('new class($con) extends Migration {', 'new class($con) { public function __construct(private $con) {}', substr($source, 5), $count);
        $this->assertSame(1, $count);
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $con)
            {
            }

            /** @param list<mixed> $values */
            public function select(string $sql, array $values = []): array
            {
                return $this->con->execute_query($sql, $values)->fetch_assoc() ?? [];
            }

            /** @param list<mixed> $values */
            public function insert(string $sql, array $values): int
            {
                $this->con->execute_query($sql, $values);

                return (int) $this->con->insert_id;
            }
        };

        (static fn (object $con): object => eval($source))($legacy)->up();
    }

    private function menu(string $opciones): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("CREATE TABLE opciones (id_opcion INT AUTO_INCREMENT PRIMARY KEY, nom_opcion VARCHAR(255) NOT NULL, ruta_opcion VARCHAR(100), niv_opcion INT NOT NULL DEFAULT 2, est_opcion VARCHAR(1) NOT NULL DEFAULT '1',
            orden INT NOT NULL DEFAULT 2, modulo INT NOT NULL, especial VARCHAR(1) NOT NULL DEFAULT '', comando VARCHAR(5) NOT NULL DEFAULT '', menu_principal INT NOT NULL, vinculado_menu INT NOT NULL DEFAULT 0,
            orden_sub_menu INT NOT NULL DEFAULT 0, estado TINYINT NOT NULL DEFAULT 1, tipo TINYINT NOT NULL DEFAULT 1, llave VARCHAR(200) NOT NULL)");
        $con->query('CREATE TABLE rol_priv (id_rolpriv INT AUTO_INCREMENT PRIMARY KEY, id_rol INT NOT NULL, id_opcion INT NOT NULL, est_rolpriv VARCHAR(1) NOT NULL, usuario_id INT NOT NULL,
            r TINYINT NOT NULL, w TINYINT NOT NULL, u TINYINT NOT NULL, d TINYINT NOT NULL)');
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, modulo, menu_principal, estado, llave) VALUES $opciones");

        return $con;
    }
}
