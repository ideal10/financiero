<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\RetiredOptions;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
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

    private const array KEPT = ['llave' => 'opciones.legacy.377', 'path' => 'ccp-ejecuPresuIngresosGraf'];

    private const array RETIRED = ['llave' => 'opciones.legacy.378', 'path' => 'ccp-ejecucionpresupuestal-inv-graf'];

    public function test_the_two_agenda_options_join_though_they_share_the_old_path(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Agenda Spid', 'plan-agenda', 0, 1, ''),
            (2, 'Agenda Spid', 'plan-agenda.php', 1, 1, NULL),
            (3, 'Agenda', 'plan-agendabusca.php', 1, 1, ''),
            (4, 'Agenda Ideal', 'plan-agenda.php?pagini=plan-principal.php', 1, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (7, 2, '', 0, 1, 0, 0, 0), (8, 3, '', 0, 1, 1, 0, 0), (9, 4, '', 0, 1, 0, 0, 0)");
        $kept = ['llave' => 'opciones.legacy.257', 'path' => 'plan-agenda'];
        $retired = new RetiredOptions($this->legacyConnection($con));

        for ($run = 0; $run < 2; $run++) {
            $retired->join($kept, ['llave' => 'opciones.legacy.280', 'path' => 'plan-agenda']);
            $retired->retire(['plan-agenda' => $kept['llave'], 'plan-agendabusca' => $kept['llave'], 'plan-agenda.php?pagini=plan-principal' => $kept['llave']]);
        }

        $this->assertSame('opciones.legacy.257|opciones.legacy.280', $this->value($con, 'SELECT GROUP_CONCAT(llave ORDER BY id_opcion SEPARATOR "|") FROM opciones WHERE id_opcion < 3'));
        $this->assertSame('0', $this->value($con, 'SELECT SUM(estado) FROM opciones WHERE id_opcion > 1'));
        $this->assertSame('7,8,9', $this->value($con, 'SELECT GROUP_CONCAT(id_rol ORDER BY id_rol) FROM rol_priv WHERE id_opcion = 1'));
    }

    public function test_joining_two_options_keeps_the_grants_and_favorites_of_both(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Ingresos', 'ccp-ejecuPresuIngresosGraf', 1, 1, 'opciones.legacy.377'),
            (2, 'Gastos', 'ccp-ejecucionpresupuestal-inv-graf', 1, 1, 'opciones.legacy.378')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (7, 1, '', 0, 0, 0, 0, 0), (7, 2, '', 0, 1, 0, 0, 0), (8, 2, '', 5, 1, 1, 0, 0)");
        $con->query('INSERT INTO opciones_favoritas (id_usuario, id_opcion) VALUES (5, 1), (5, 2), (6, 2)');
        $retired = new RetiredOptions($this->legacyConnection($con));

        $retired->join(self::KEPT, self::RETIRED);
        $retired->join(self::KEPT, self::RETIRED);

        $this->assertSame('1,0', $this->value($con, 'SELECT GROUP_CONCAT(estado ORDER BY id_opcion) FROM opciones'));
        $this->assertSame('7|0|1|0, 8|5|1|1', $this->value($con, "SELECT GROUP_CONCAT(CONCAT_WS('|', id_rol, usuario_id, r, w) ORDER BY id_rol SEPARATOR ', ') FROM rol_priv WHERE id_opcion = 1"));
        $this->assertSame('5,6', $this->value($con, 'SELECT GROUP_CONCAT(id_usuario ORDER BY id_usuario) FROM opciones_favoritas WHERE id_opcion = 1'));
    }

    /** The sync links key-less rows by name, and the kept option has a new one. */
    public function test_joining_gives_the_llave_to_the_rows_that_have_none(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Ingresos', 'ccp-ejecuPresuIngresosGraf.php', 1, 1, ''),
            (2, 'Gastos', 'ccp-ejecucionpresupuestal-inv-graf', 1, 1, NULL)");

        (new RetiredOptions($this->legacyConnection($con)))->join(self::KEPT, self::RETIRED);

        $this->assertSame('opciones.legacy.377|1, opciones.legacy.378|0', $this->value($con, "SELECT GROUP_CONCAT(CONCAT_WS('|', llave, estado) ORDER BY id_opcion SEPARATOR ', ') FROM opciones"));
    }

    public function test_deleting_removes_the_option_with_its_grants_and_favorites(): void
    {
        $con = $this->menu();
        $con->query('CREATE TABLE opcion_menu (id int NOT NULL AUTO_INCREMENT PRIMARY KEY, id_opcion int NOT NULL)');
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Fuentes DANE', 'plan-buscaFuentesPpi', 1, 1, 'opciones.legacy.460'),
            (2, 'Fuentes PPI', 'plan-buscaFuentesPpi.php', 1, 1, ''),
            (3, 'Otra', 'plan-otra', 1, 1, NULL)");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id) VALUES (7, 1, '', 0), (7, 2, '', 0), (7, 3, '', 0)");
        $con->query('INSERT INTO opciones_favoritas (id_usuario, id_opcion) VALUES (5, 1), (5, 3)');
        $con->query('INSERT INTO opcion_menu (id_opcion) VALUES (2), (3)');
        $retired = new RetiredOptions($this->legacyConnection($con));
        $options = [['llave' => 'opciones.legacy.460'], ['path' => 'plan-buscaFuentesPpi']];

        $this->assertSame(2, $retired->delete($options));
        $this->assertSame(0, $retired->delete($options));
        foreach (['opciones', 'rol_priv', 'opciones_favoritas', 'opcion_menu'] as $table) {
            $this->assertSame('3', $this->value($con, "SELECT GROUP_CONCAT(id_opcion) FROM $table"), $table);
        }
    }

    /** The kept option still has the old path until the sync runs. */
    public function test_deleting_by_path_moves_the_grants_and_spares_the_keyed_option(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Periodos de gobierno', 'para-buscaPeriodoGobiernos', 1, 1, 'opciones.legacy.458'),
            (2, 'Periodos de gobierno', 'para-buscaPeriodoGobiernos', 1, 1, ''),
            (3, 'Periodos', 'para-buscaPeriodoGobiernos.php', 0, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (7, 1, '', 0, 1, 0, 0, 0), (7, 2, '', 0, 1, 1, 0, 0), (8, 2, '', 0, 1, 0, 0, 0), (9, 3, '', 0, 1, 1, 1, 1)");

        $deleted = (new RetiredOptions($this->legacyConnection($con)))->delete([['path' => 'para-buscaPeriodoGobiernos', 'replacement' => 'opciones.legacy.458']]);

        $this->assertSame(2, $deleted);
        $this->assertSame('1', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM opciones'));
        // A hidden option gave no access: its grants are not carried over.
        $this->assertSame('1|7|1|1, 1|8|1|0', $this->value($con, "SELECT GROUP_CONCAT(CONCAT_WS('|', id_opcion, id_rol, r, w) ORDER BY id_rol SEPARATOR ', ') FROM rol_priv"));
    }

    public function test_deleting_leaves_the_row_when_the_replacing_option_is_missing(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES (2, 'Periodos', 'para-buscaPeriodoGobiernos', 1, 1, '')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id) VALUES (7, 2, '', 0)");

        $this->assertSame(0, (new RetiredOptions($this->legacyConnection($con)))->delete([['path' => 'para-buscaPeriodoGobiernos', 'replacement' => 'opciones.legacy.458']]));
        $this->assertSame('1|1', $this->value($con, "SELECT CONCAT_WS('|', (SELECT COUNT(*) FROM opciones), (SELECT COUNT(*) FROM rol_priv))"));
    }

    /**
     * Las opciones de planeación eliminadas: Variables.php ya no las declara
     * (el inicio de sesión las crearía otra vez), las que las reemplazan sí,
     * y sus páginas se borraron.
     */
    public function test_the_unused_planeacion_options_are_deleted(): void
    {
        $menu = (string) file_get_contents(__DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php');
        $source = (string) file_get_contents(__DIR__ . '/../../../Database/Migraciones/2026_12_23_000110_delete_unused_planeacion_options.php');
        preg_match_all("/'(llave|path|replacement)' => '([^']+)'/", $source, $matches, PREG_SET_ORDER);

        $this->assertCount(12, $matches);
        foreach ($matches as [, $kind, $value]) {
            match ($kind) {
                'llave' => $this->assertStringNotContainsString("\"$value\"", $menu),
                'replacement' => $this->assertStringContainsString("\"$value\"", $menu),
                default => $this->assertFileDoesNotExist(__DIR__ . "/../../../$value.php"),
            };
        }
    }

    /** Se borran las de Planeación > Procesos, con llave o sin ella; las de Almacén quedan. */
    public function test_the_planeacion_procesos_options_are_deleted_and_almacen_keeps_its_own(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Expedir Certificado BPIM', 'plan-expedirbppim', 1, 1, 'opciones.legacy.261'),
            (2, 'Radicación de Proyectos', 'plan-bancoproyctos.php', 1, 1, ''),
            (3, 'Plan anual de adquisiciones', 'plan-planAnualCompras', 1, 1, ''),
            (4, 'Plan anual de adquisiciones', NULL, 1, 1, 'opciones.plan-anual-adquisiciones'),
            (5, 'Menú de plan anual de adquisiciones', 'plan-menuPlanAnualAdquisiciones', 1, 1, 'opciones.legacy.215')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r) VALUES (7, 1, '', 0, 1), (7, 3, '', 0, 1), (7, 5, '', 0, 1)");
        $source = (string) file_get_contents(__DIR__ . '/../../../Database/Migraciones/2026_12_26_000126_delete_planeacion_procesos_options.php');
        preg_match_all("/\['(llave|path)' => '([^']+)'\]/", $source, $matches, PREG_SET_ORDER);

        (new RetiredOptions($this->legacyConnection($con)))->delete(array_map(static fn (array $match): array => [$match[1] => $match[2]], $matches));

        $this->assertSame('4,5', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion ORDER BY id_opcion) FROM opciones'));
        $this->assertSame('5', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM rol_priv'));
        $menu = (string) file_get_contents(__DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php');
        $this->assertDoesNotMatchRegularExpression('/"opciones\.legacy\.(261|285)"/', $menu);
    }

    /** Se borra Recibos de Caja Masivos, con llave o sin ella; las demás de Herramientas quedan. */
    public function test_the_massive_cash_receipts_option_is_deleted(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Recibos de Caja Masivos', 'teso-planosbusca', 1, 1, 'opciones.legacy.166'),
            (2, 'Recibos de Caja Masivos', 'teso-planosbusca.php', 1, 1, ''),
            (3, 'Cambio de Banco', 'tesoreria/cambio-banco/menu', 1, 1, 'opciones.legacy.167')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r) VALUES (7, 1, '', 0, 1), (7, 2, '', 0, 1), (7, 3, '', 0, 1)");
        $this->deleteOptionsOf($con, '2026_12_27_000135_delete_recibos_caja_masivos_option');

        $this->assertSame('3', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM opciones'));
        $this->assertSame('3', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM rol_priv'));
        $menu = (string) file_get_contents(__DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php');
        $this->assertStringNotContainsString('"opciones.legacy.166"', $menu);
    }

    /** Se borra Base Rec. Banco, que solo está en la base; las de rutas parecidas quedan. */
    public function test_the_bank_file_option_is_deleted(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Base Rec. Banco', 'teso-planos.php', 1, 1, ''),
            (2, 'Otra', 'teso-planosmasivo', 1, 1, ''),
            (3, 'Cambio de Banco', 'tesoreria/cambio-banco/menu', 1, 1, 'opciones.legacy.167')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r) VALUES (7, 1, '', 0, 1), (7, 3, '', 0, 1)");
        $this->deleteOptionsOf($con, '2026_12_27_000138_delete_base_rec_banco_option');

        $this->assertSame('2,3', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion ORDER BY id_opcion) FROM opciones'));
        $this->assertSame('3', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM rol_priv'));
    }

    /** Se borra Reportes Personalizados, con llave o sin ella; los demás informes quedan. */
    public function test_the_custom_reports_option_is_deleted(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Reportes Personalizados', 'teso-reportespersonalizados', 1, 1, 'opciones.legacy.187'),
            (2, 'Reportes Personalizados', 'teso-reportespersonalizados.php', 1, 1, ''),
            (3, 'Informes Retenciones', 'tesoreria/informes/retenciones/menu', 1, 1, 'opciones.legacy.188')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r) VALUES (7, 1, '', 0, 1), (7, 2, '', 0, 1), (7, 3, '', 0, 1)");

        $this->deleteOptionsOf($con, '2026_12_27_000139_delete_reportes_personalizados_option');

        $this->assertSame('3', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM opciones'));
        $this->assertSame('3', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM rol_priv'));
        $menu = (string) file_get_contents(__DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php');
        $this->assertStringNotContainsString('"opciones.legacy.187"', $menu);
    }

    /** Borra las opciones que dice esa migración. */
    private function deleteOptionsOf(mysqli $con, string $migration): void
    {
        $source = (string) file_get_contents(__DIR__ . "/../../../Database/Migraciones/{$migration}.php");
        preg_match_all("/\['(llave|path)' => '([^']+)'\]/", $source, $matches, PREG_SET_ORDER);

        (new RetiredOptions($this->legacyConnection($con)))->delete(array_map(static fn (array $match): array => [$match[1] => $match[2]], $matches));
    }

    /** Presupuesto > Reportes > Graficos tiene una sola opción visible: el tablero presupuestal. */
    public function test_graficos_has_only_the_budget_dashboard(): void
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';
        $secciones = [];
        foreach (get_defined_constants(true)['user'] as $value) {
            foreach (is_array($value) ? ($value['menu'] ?? []) : [] as $menu) {
                $secciones += array_column($menu['secciones'] ?? [], null, 'llave');
            }
        }
        $visibles = array_values(array_filter($secciones['secciones.legacy.14']['opciones'], static fn (array $opcion): bool => $opcion['estado'] === 1));

        $this->assertSame([['opciones.legacy.377', 'Tablero presupuestal', 'presupuesto/reportes/graficos/tablero']], array_map(static fn (array $opcion): array => [$opcion['llave'], $opcion['nombre'], $opcion['ruta']], $visibles));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function retiringMigrations(): array
    {
        $migrations = [];
        foreach (glob(__DIR__ . '/../../../Database/Migraciones/*_retire_*.php') ?: [] as $file) {
            $migrations[basename($file)] = [$file];
        }

        return $migrations;
    }

    #[DataProvider('retiringMigrations')]
    public function test_the_migration_maps_every_deleted_page_to_an_option_variables_declares(string $migration): void
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';
        $source = (string) file_get_contents($migration);
        // The path may be saved with .php and a query string.
        preg_match_all("/'([\\w-]+)(?:\\.php)?(?:\\?[^']*)?' => '(opciones\\.[^']+)'/", $source, $matches);
        preg_match_all("/'([\\w-]+)' => null\\b/", $source, $hiddenOnly);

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

        $this->assertNotEmpty([...$matches[1], ...$hiddenOnly[1]], 'the migration retires at least one page');
        // Una migración posterior (000113) movió sus permisos a Recibo de caja y la borró.
        foreach (array_diff(array_unique($matches[2]), ['opciones.legacy.105']) as $llave) {
            $this->assertArrayHasKey($llave, $llaves);
        }
        foreach ([...$matches[1], ...$hiddenOnly[1]] as $page) {
            $this->assertFileDoesNotExist(__DIR__ . "/../../../$page.php", 'the migration hides options of deleted pages only');
        }
    }

    /**
     * Las herramientas de Presupuesto retiradas: las páginas de la migración
     * se borraron y sus opciones con llave quedan ocultas en Variables.php.
     */
    public function test_the_presupuesto_herramientas_options_are_retired(): void
    {
        $this->assertRetired('2026_12_20_000082_retire_presupuesto_herramientas_options', 'ccp-adicion', ['opciones.legacy.379', 'opciones.legacy.380', 'opciones.legacy.384']);
    }

    /**
     * Los reportes de Presupuesto retirados: los RP por contrato y los gastos
     * de inversión, con su sección del menú.
     */
    public function test_the_presupuesto_report_options_are_retired(): void
    {
        $this->assertRetired('2026_12_22_000097_retire_presupuesto_report_options', 'ccp-buscarContratos', ['opciones.legacy.374', 'secciones.legacy.12', 'opciones.legacy.368', 'opciones.legacy.369']);
    }

    /**
     * Las opciones retiradas de Parametrización › Presupuesto: Orden
     * presupuestal, Datos Básicos, Unidad Ejecutora y Tipo Movimiento.
     */
    public function test_the_presupuesto_settings_options_are_retired(): void
    {
        $this->assertRetired('2026_12_22_000103_retire_presupuesto_settings_options', 'presu-datosbasicos', ['opciones.legacy.475', 'opciones.legacy.477', 'opciones.legacy.479', 'opciones.legacy.480', 'opciones.legacy.483']);
        $this->assertFileDoesNotExist(__DIR__ . '/../../../presu-datosbasicoscgr.php', 'el menú CGR solo se abría desde Datos Básicos');
    }

    /**
     * Las páginas de la migración se borraron y las llaves quedan ocultas en
     * Variables.php.
     *
     * @param  list<string>  $llaves
     */
    private function assertRetired(string $migracion, string $pagina, array $llaves): void
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';
        $source = (string) file_get_contents(__DIR__ . "/../../../Database/Migraciones/$migracion.php");
        preg_match_all("/'([\\w-]+)' => null/", $source, $matches);

        $this->assertContains($pagina, $matches[1]);
        foreach ($matches[1] as $page) {
            $this->assertFileDoesNotExist(__DIR__ . "/../../../$page.php", 'the migration hides options of deleted pages only');
        }

        $opciones = [];
        $buscar = static function (array $nodo) use (&$buscar, &$opciones): void {
            if (isset($nodo['llave'])) {
                $opciones[$nodo['llave']] = $nodo['estado'] ?? null;
            }
            foreach ($nodo as $hijo) {
                if (is_array($hijo)) {
                    $buscar($hijo);
                }
            }
        };
        foreach (get_defined_constants(true)['user'] as $value) {
            if (is_array($value)) {
                $buscar($value);
            }
        }
        foreach ($llaves as $llave) {
            $this->assertSame(0, $opciones[$llave] ?? null, "$llave queda oculta");
        }
    }

    /**
     * Los auxiliares de CDP y RP de Presupuesto > Reportes se borraron: sus
     * opciones y la sección "Libros presupuestales" que las agrupaba quedan
     * ocultas en Variables.php (tienen llave, así que no hace falta migración).
     */
    public function test_the_libros_presupuestales_section_is_retired(): void
    {
        require_once __DIR__ . '/../../../Librerias/services/Navegacion/Utiles/Variables.php';
        $estados = [];
        $buscar = static function (array $nodo) use (&$buscar, &$estados): void {
            if (isset($nodo['llave'])) {
                $estados[$nodo['llave']] = [$nodo['nombre'] ?? '', $nodo['estado'] ?? null];
            }
            foreach ($nodo as $hijo) {
                if (is_array($hijo)) {
                    $buscar($hijo);
                }
            }
        };
        foreach (get_defined_constants(true)['user'] as $value) {
            if (is_array($value)) {
                $buscar($value);
            }
        }

        $this->assertSame(['Libros presupuestales', 0], $estados['secciones.legacy.10'] ?? null);
        $this->assertSame(['Auxiliar certificados de disponibilidades presupuestal', 0], $estados['opciones.legacy.359'] ?? null);
        $this->assertSame(['Auxiliar registros presupuestales', 0], $estados['opciones.legacy.360'] ?? null);
        foreach (['ccp-informeCDP', 'ccp-informeRP', 'ccp-excelInformeCDP', 'ccp-excelInformeRP', 'ccp-librosppto'] as $page) {
            $this->assertFileDoesNotExist(__DIR__ . "/../../../$page.php");
        }
    }

    /** Anular recibo de caja se hace ahora desde Ver, con el permiso `d` de Recibo de caja. */
    public function test_moving_an_action_gives_delete_only_to_who_could_open_the_retired_option(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Recibo de Caja', 'tesoreria/recaudos/recibos-caja/crear', 1, 1, 'opciones.legacy.104'),
            (2, 'Anular Recibo de Caja', 'tesoreria/recaudos/anular-recibos-caja/buscar', 1, 1, 'opciones.legacy.105')");
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES
            (5, 1, '', 0, 1, 1, 1, 0), (5, 2, '', 0, 0, 0, 0, 0),
            (20, 1, '', 0, 1, 1, 1, 1),
            (23, 1, '', 0, 1, 1, 0, 0), (23, 2, '', 0, 1, 1, 1, 0),
            (24, 2, '', 0, 1, 1, 1, 1),
            (25, 1, '', 0, 1, 1, 0, 0), (25, 2, '', 8, 1, 0, 0, 0),
            (26, 1, '', 9, 1, 0, 0, 0), (26, 2, '', 0, 1, 0, 0, 0)");
        $retired = new RetiredOptions($this->legacyConnection($con));

        for ($run = 0; $run < 2; $run++) {
            $retired->moveActionToDelete(
                ['llave' => 'opciones.legacy.104', 'path' => 'teso-recibocaja'],
                ['llave' => 'opciones.legacy.105', 'path' => 'teso-anularecibocaja'],
            );
        }

        $this->assertSame('1', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion) FROM opciones'));
        $this->assertSame(
            '5:0 1110, 20:0 1110, 23:0 1101, 24:0 1001, 25:0 1100, 25:8 1101, 26:0 1001, 26:9 1001',
            $this->value($con, "SELECT GROUP_CONCAT(CONCAT(id_rol, ':', usuario_id, ' ', r, w, u, d) ORDER BY id_rol, usuario_id SEPARATOR ', ') FROM rol_priv"),
        );
    }

    public function test_anular_recibo_caja_left_the_menu(): void
    {
        $menu = (string) file_get_contents(__DIR__.'/../../../Librerias/services/Navegacion/Utiles/Variables.php');

        $this->assertStringNotContainsString('"opciones.legacy.105"', $menu);
        $this->assertStringNotContainsString('anular-recibos-caja', $menu);
    }

    /** Devolución de comisión estaba en Pagos y en Recaudo; queda la de Recaudo. */
    public function test_the_duplicated_refund_option_leaves_pagos_and_nobody_loses_access(): void
    {
        $con = $this->menu();
        $con->query("INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, estado, tipo, llave) VALUES
            (1, 'Devolucion por Comision', 'tesoreria/pagos/devolucion-comision/crear', 1, 1, 'opciones.legacy.117'),
            (2, 'Devolución de Comisión', 'tesoreria/pagos/devolucion-comision/crear', 1, 1, 'opciones.legacy.146'),
            (3, 'Devolucion de comision', 'tesoreria/pagos/devolucion-comision/crear', 0, 1, 'opciones.legacy.149'),
            (4, 'Devolucion de comision', 'teso-devolucion-comision-crear', 0, 1, NULL),
            (5, 'Consignaciones', 'tesoreria/traslados/consignaciones/crear', 1, 1, 'opciones.legacy.1')");
        // El usuario 5 entra por su rol en Pagos y tiene en cero la suya de Recaudo; el 8, al revés.
        $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES
            (6, 1, '', 0, 0, 0, 0, 0), (6, 2, '', 0, 1, 1, 0, 0),
            (7, 1, '', 0, 0, 0, 0, 0), (7, 2, '', 0, 0, 0, 0, 0), (7, 5, '', 0, 1, 1, 1, 1),
            (12, 2, '', 0, 1, 1, 1, 1), (12, 1, '', 5, 0, 0, 0, 0),
            (13, 1, '', 0, 1, 0, 0, 0), (13, 2, '', 8, 0, 0, 0, 0),
            (14, 4, '', 0, 1, 1, 1, 1)");
        $con->query('INSERT INTO opciones_favoritas VALUES (5, 2), (8, 1), (8, 2)');

        for ($run = 0; $run < 2; $run++) {
            $this->runMigration('2026_12_25_000119_remove_devolucion_comision_from_pagos', $this->legacyConnection($con));
        }

        $this->assertSame('1,5', $this->value($con, 'SELECT GROUP_CONCAT(id_opcion ORDER BY id_opcion) FROM opciones'));
        $this->assertSame(
            '6:0 1100, 7:0 0000, 12:0 1111, 12:5 1111, 13:0 1000, 13:8 1000',
            $this->value($con, "SELECT GROUP_CONCAT(CONCAT(id_rol, ':', usuario_id, ' ', r, w, u, d) ORDER BY id_rol, usuario_id SEPARATOR ', ') FROM rol_priv WHERE id_opcion = 1"),
        );
        $this->assertSame('1', $this->value($con, 'SELECT COUNT(*) FROM rol_priv WHERE id_opcion <> 1'));
        $this->assertSame('5:1,8:1', $this->value($con, "SELECT GROUP_CONCAT(CONCAT(id_usuario, ':', id_opcion) ORDER BY id_usuario) FROM opciones_favoritas"));
    }

    public function test_the_refund_option_is_only_in_recaudo(): void
    {
        $menu = (string) file_get_contents(__DIR__.'/../../../Librerias/services/Navegacion/Utiles/Variables.php');

        $this->assertSame(1, substr_count($menu, '"tesoreria/pagos/devolucion-comision/crear"'));
        $this->assertStringContainsString('"opciones.legacy.117"', $menu);
        foreach ([146, 148, 149, 150] as $key) {
            $this->assertStringNotContainsString("\"opciones.legacy.{$key}\"", $menu);
        }
    }

    private function runMigration(string $name, object $connection): void
    {
        $source = (string) file_get_contents(__DIR__."/../../../Database/Migraciones/{$name}.php");
        $source = str_replace('new class($con) extends Migration {', 'new class($con) { public function __construct(private $con) {}', substr($source, 5), $count);
        $this->assertSame(1, $count);

        (static fn (object $con): object => eval($source))($connection)->up();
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
        $con->query('CREATE TABLE opciones_favoritas (id_usuario int NOT NULL, id_opcion int NOT NULL, PRIMARY KEY (id_usuario, id_opcion))');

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
