<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Inventory;

use App\Identity\Inventory\UserTableAccess;
use App\Identity\Inventory\UserTableReference;
use App\Identity\Inventory\UserTableScanner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserTableScannerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, UserTableAccess, list<string>}>
     */
    public static function references(): iterable
    {
        yield 'lookup by document' => [
            '$sql = "SELECT nom_usu FROM usuarios WHERE cc_usu = \'$cedula\'";',
            UserTableAccess::Lookup,
            ['nom_usu', 'cc_usu'],
        ];
        yield 'backtick-quoted table' => [
            '$sql = "SELECT * FROM `usuarios` WHERE `usu_usu` = \'$nick\'";',
            UserTableAccess::Lookup,
            ['*', 'usu_usu'],
        ];
        yield 'inner join' => [
            '$sql = "SELECT u.nom_usu, r.nom_rol FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol";',
            UserTableAccess::Join,
            ['nom_usu', 'id_rol'],
        ];
        yield 'joined by another table' => [
            '$sql = "SELECT det.cargo, u.cc_usu FROM adm_firmas det INNER JOIN usuarios u ON det.usuario = u.id_usu";',
            UserTableAccess::Join,
            ['id_usu', 'cc_usu'],
        ];
        yield 'comma join, table first' => [
            '$sql = "SELECT dominios.valor_final FROM usuarios,dominios WHERE usuarios.cc_usu=$sesion";',
            UserTableAccess::Join,
            ['cc_usu'],
        ];
        yield 'comma join, table second' => [
            '$sql = "SELECT U.nom_usu FROM roles R, usuarios U WHERE U.id_rol = R.id_rol";',
            UserTableAccess::Join,
            ['nom_usu', 'id_rol'],
        ];
        yield 'qualified column only' => [
            '$where = " AND (usuarios.nom_usu LIKE \'%$search%\')";',
            UserTableAccess::Lookup,
            ['nom_usu'],
        ];
        yield 'password check' => [
            '$sql = "SELECT U.nom_usu FROM usuarios U, roles R WHERE U.usu_usu = \'$users\' AND U.pass_usu = \'$pass\'";',
            UserTableAccess::Credentials,
            ['nom_usu', 'usu_usu', 'pass_usu'],
        ];
        yield 'insert' => [
            '$sql = "INSERT INTO usuarios (nom_usu, cc_usu) VALUES (?, ?)";',
            UserTableAccess::Insert,
            ['nom_usu', 'cc_usu'],
        ];
        yield 'password update is an update' => [
            '$sql = "UPDATE usuarios SET pass_usu = ? WHERE id_usu = 1";',
            UserTableAccess::Update,
            ['id_usu', 'pass_usu'],
        ];
        yield 'delete' => [
            '$this->delete("DELETE FROM usuarios WHERE id_rol = $id");',
            UserTableAccess::Delete,
            ['id_rol'],
        ];
        yield 'single-quoted' => [
            "\$sql = 'SELECT id_usu FROM usuarios WHERE est_usu = 1';",
            UserTableAccess::Lookup,
            ['id_usu', 'est_usu'],
        ];
        yield 'heredoc' => [
            "\$sql = <<<SQL\n    SELECT correo\n    FROM usuarios\n    WHERE id_usu = {\$id}\n    SQL;",
            UserTableAccess::Lookup,
            ['id_usu', 'correo'],
        ];
    }

    /**
     * @param  list<string>  $columns
     */
    #[DataProvider('references')]
    public function test_it_finds_and_classifies_a_reference(string $statement, UserTableAccess $access, array $columns): void
    {
        $references = (new UserTableScanner())->scanSource('page.php', "<?php\n{$statement}\n");

        $this->assertEquals([new UserTableReference('page.php', 2, $access, $columns)], $references);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonReferences(): iterable
    {
        yield 'line comment' => ['// $sql = "SELECT nom_usu FROM usuarios";'];
        yield 'block comment' => ["/*\n\$sql = \"SELECT nom_usu FROM usuarios\";\n*/"];
        yield 'privileges table' => ['$sql = "SELECT * FROM usuarios_privilegios WHERE id_usu = \'$id\'";'];
        yield 'table with a longer name' => ['$sql = "SELECT * FROM servusuarios";'];
        yield 'script file name' => ['$data["js"] = "Administracion/Sistema/usuarios.js";'];
        yield 'spreadsheet file name' => ['header("Content-Disposition: attachment;filename=\"Listado Usuarios.xls\"");'];
        yield 'screen label' => ['echo "<h2>Gestión de Usuarios</h2>";'];
        yield 'screen link' => ['echo "<a href=\'adm-usuarios.php\'>Usuarios</a>";'];
    }

    #[DataProvider('nonReferences')]
    public function test_it_ignores_what_is_not_sql_on_the_table(string $statement): void
    {
        $this->assertSame([], (new UserTableScanner())->scanSource('page.php', "<?php\n{$statement}\n"));
    }

    public function test_sql_split_over_lines_and_concatenations_counts_once_at_its_first_line(): void
    {
        $source = <<<'PHP'
            <?php
            if ($ok) {
                $sql = "SELECT u.nom_usu, u.cc_usu "
                    . "FROM usuarios u "
                    . "WHERE u.id_usu = {$row['id']} AND u.est_usu = '1'";
                $res = mysqli_query($link, $sql);
            }
            PHP;

        $references = (new UserTableScanner())->scanSource('page.php', $source);

        $this->assertEquals(
            [new UserTableReference('page.php', 3, UserTableAccess::Lookup, ['id_usu', 'nom_usu', 'cc_usu', 'est_usu'])],
            $references,
        );
    }

    public function test_separate_statements_count_separately(): void
    {
        $source = <<<'PHP'
            <?php
            $a = "SELECT nom_usu FROM usuarios WHERE cc_usu = '$cc'";
            $b = "SELECT nombre FROM terceros";
            $c = "UPDATE usuarios SET est_usu = 0 WHERE id_usu = $id";
            PHP;

        $references = (new UserTableScanner())->scanSource('page.php', $source);

        $this->assertSame([2, 4], array_map(static fn (UserTableReference $r): int => $r->line, $references));
        $this->assertSame([UserTableAccess::Lookup, UserTableAccess::Update], array_map(static fn (UserTableReference $r): UserTableAccess => $r->access, $references));
    }

    public function test_it_scans_php_and_inc_files_outside_the_excluded_directories(): void
    {
        $root = sys_get_temp_dir().'/user-table-scanner-'.bin2hex(random_bytes(4));
        $sql = '<?php $sql = "SELECT nom_usu FROM usuarios";';
        $files = [
            'b-page.php' => $sql,
            'a-page.php' => "<?php\n\n".$sql.' $other = "DELETE FROM usuarios";',
            'Modelos/Auth/LoginModel.php' => $sql,
            'comun.inc' => $sql,
            'notes.txt' => $sql,
            'page.php.rej' => $sql,
            'clean.php' => '<?php echo "Usuarios";',
            'vendor/lib/a.php' => $sql,
            '.claude/worktrees/other-branch/lib/a.php' => $sql,
            'tests/Unit/a.php' => $sql,
            'docs/a.php' => $sql,
        ];
        foreach ($files as $path => $contents) {
            @mkdir(dirname("{$root}/{$path}"), 0777, true);
            file_put_contents("{$root}/{$path}", $contents);
        }

        try {
            $references = (new UserTableScanner())->scanTree($root.'/');
        } finally {
            exec('rm -rf '.escapeshellarg($root));
        }

        $this->assertSame(
            [['Modelos/Auth/LoginModel.php', 1], ['a-page.php', 3], ['a-page.php', 3], ['b-page.php', 1], ['comun.inc', 1]],
            array_map(static fn (UserTableReference $r): array => [$r->path, $r->line], $references),
        );
        $this->assertSame(
            ['Modelos/Auth/LoginModel.php' => 1, 'a-page.php' => 2, 'b-page.php' => 1, 'comun.inc' => 1],
            UserTableScanner::countByPath($references),
        );
    }

    public function test_only_the_legacy_directory_is_exempt(): void
    {
        $this->assertTrue(UserTableScanner::isExempt('app/Identity/Legacy/LegacyUserDirectory.php'));
        $this->assertFalse(UserTableScanner::isExempt('app/Identity/UserDirectory.php'));
        $this->assertFalse(UserTableScanner::isExempt('app/Treasury/Disbursement/DisbursementRepository.php'));
        $this->assertFalse(UserTableScanner::isExempt('adm-verusuario.php'));
    }
}
