<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\RetiredOptions;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class RetiredOptionsTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_a_keyless_option_on_a_retired_page_is_hidden_and_its_grants_move(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Recibo de Caja', 'tesoreria/recaudos/recibos-caja/crear', 1, 1, 'opciones.legacy.104'),
            (2, 'Recibo Caja viejo', 'teso-recibocaja.php', 1, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (7, 2, '', 0, 1, 1, 0, 0)");

        $hidden = (new RetiredOptions($this->legacyConnection($con)))->retire(['teso-recibocaja' => 'opciones.legacy.104']);

        $this->assertSame(1, $hidden);
        $this->assertSame('0', $this->value($con, 'SELECT estado FROM opciones WHERE id_opcion = 2'));
        $this->assertSame('7|0|1|1|0|0', $this->value($con, "SELECT CONCAT_WS('|', id_rol, usuario_id, r, w, u, d) FROM rol_priv WHERE id_opcion = 1"));
    }

    public function test_an_existing_grant_on_the_new_option_keeps_every_flag_either_gave(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Gestion CDP', 'presupuesto/procesos/cdp/menu', 1, 1, 'opciones.legacy.338'),
            (2, 'Gestion CDP', 'ccp-gestioncdp.php', 1, 1, NULL)");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES
            (7, 1, '', 0, 1, 0, 0, 1),
            (7, 2, '', 0, 1, 1, 0, 0)");

        (new RetiredOptions($this->legacyConnection($con)))->retire(['ccp-gestioncdp' => 'opciones.legacy.338']);

        $this->assertSame('1', $this->value($con, 'SELECT COUNT(*) FROM rol_priv WHERE id_opcion = 1'));
        $this->assertSame('1|1|0|1', $this->value($con, "SELECT CONCAT_WS('|', r, w, u, d) FROM rol_priv WHERE id_opcion = 1"));
    }

    public function test_options_with_llave_and_other_pages_are_left_alone(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Recibo de Caja', 'teso-recibocaja', 1, 1, 'opciones.legacy.104'),
            (2, 'Cierre Diario', 'teso-cierrecaja.php', 1, 1, '')");

        $hidden = (new RetiredOptions($this->legacyConnection($con)))->retire(['teso-recibocaja' => 'opciones.legacy.104']);

        $this->assertSame(0, $hidden);
        $this->assertSame('2', $this->value($con, 'SELECT SUM(estado) FROM opciones'));
    }

    public function test_a_page_without_replacement_is_only_hidden_and_running_again_changes_nothing(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES (2, 'Historial', 'mipg-historial_publicaciones', 1, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id) VALUES (7, 2, '', 0)");
        $retired = new RetiredOptions($this->legacyConnection($con));

        $this->assertSame(1, $retired->retire(['mipg-historial_publicaciones' => null]));
        $this->assertSame(0, $retired->retire(['mipg-historial_publicaciones' => null]));
        $this->assertSame('0', $this->value($con, 'SELECT estado FROM opciones WHERE id_opcion = 2'));
        $this->assertSame('1', $this->value($con, 'SELECT COUNT(*) FROM rol_priv'));
    }

    public function test_without_the_replacing_option_the_row_is_left_for_the_sync(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES (2, 'Recibo de Caja', 'teso-recibocaja', 1, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id) VALUES (7, 2, '', 0)");

        $hidden = (new RetiredOptions($this->legacyConnection($con)))->retire(['teso-recibocaja' => 'opciones.legacy.104']);

        $this->assertSame(0, $hidden);
        $this->assertSame('1', $this->value($con, 'SELECT estado FROM opciones WHERE id_opcion = 2'));
    }

    public function test_the_migration_maps_every_deleted_page_to_an_option_variables_declares(): void
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';
        $source = (string) file_get_contents(__DIR__ . '/../../../Database/Migraciones/2026_12_20_000081_retire_redirected_menu_options.php');
        preg_match_all("/'([\\w-]+)' => '(opciones\\.[^']+)'/", $source, $matches);

        $llaves = [];
        foreach (get_defined_constants(true)['user'] as $value) {
            if (is_array($value)) {
                array_walk_recursive($value, static function (mixed $item, string|int $key) use (&$llaves): void {
                    if ($key === 'llave' && is_string($item)) {
                        $llaves[$item] = true;
                    }
                });
            }
        }

        $this->assertNotEmpty($matches[2]);
        foreach (array_unique($matches[2]) as $llave) {
            $this->assertArrayHasKey($llave, $llaves);
        }
        foreach ($matches[1] as $page) {
            $this->assertFileDoesNotExist(__DIR__ . "/../../../$page.php", 'the migration hides options of deleted pages only');
        }
    }

    private function menu(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("CREATE TABLE opciones (
            id_opcion int NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nom_opcion varchar(255) NOT NULL,
            ruta_opcion varchar(100) DEFAULT NULL,
            estado tinyint NOT NULL DEFAULT 1,
            tipo tinyint NOT NULL DEFAULT 1,
            llave varchar(200) NULL
        )");
        $con->query("CREATE TABLE rol_priv (
            id_rolpriv int NOT NULL AUTO_INCREMENT PRIMARY KEY,
            id_rol int NOT NULL,
            id_opcion int NOT NULL,
            est_rolpriv varchar(1) NOT NULL,
            usuario_id int NOT NULL,
            r tinyint(1) NOT NULL DEFAULT 1,
            w tinyint(1) NOT NULL DEFAULT 1,
            u tinyint(1) NOT NULL DEFAULT 1,
            d tinyint(1) NOT NULL DEFAULT 1
        )");

        return $con;
    }

    /**
     * The legacy Mysql API (select, select_all, insert, update with
     * positional placeholders) over the throwaway database.
     */
    private function legacyConnection(mysqli $con): object
    {
        return new class ($con) {
            public function __construct(private readonly mysqli $con)
            {
            }

            /** @param list<mixed> $values */
            public function select(string $sql, array $values = []): array
            {
                return $this->select_all($sql, $values)[0] ?? [];
            }

            /** @param list<mixed> $values */
            public function select_all(string $sql, array $values = []): array
            {
                $result = $this->con->execute_query($sql, $values);

                return $result === true ? [] : $result->fetch_all(MYSQLI_ASSOC);
            }

            /** @param list<mixed> $values */
            public function insert(string $sql, array $values): int
            {
                $this->con->execute_query($sql, $values);

                return (int) $this->con->insert_id;
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): bool
            {
                return (bool) $this->con->execute_query($sql, $values);
            }
        };
    }

    private function value(mysqli $con, string $sql): ?string
    {
        $row = $con->query($sql)->fetch_row();

        return $row[0] ?? null;
    }
}
