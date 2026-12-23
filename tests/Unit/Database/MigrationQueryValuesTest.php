<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use App\Database\QueryPlaceholders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Runs the up() of every migration in Database/Migraciones against a Mysql
 * stand-in that records each statement, and checks that every statement gets
 * one value per placeholder: PDO throws HY093 otherwise, and the login runs
 * the pending migrations, so one such statement takes the login down.
 *
 * Each case runs in its own process, where the stand-in takes the name of
 * the legacy Mysql class (Librerias/core/Mysql.php needs BASE_URL and opens a
 * connection on construction).
 */
final class MigrationQueryValuesTest extends TestCase
{
    private const string MIGRATIONS = __DIR__.'/../../../Database/Migraciones';

    /**
     * @return iterable<string, array{string}>
     */
    public static function migrations(): iterable
    {
        $files = glob(self::MIGRATIONS.'/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            yield basename($file) => [$file];
        }
    }

    #[DataProvider('migrations')]
    #[RunInSeparateProcess]
    public function test_every_statement_gets_one_value_per_placeholder(string $file): void
    {
        $con = self::recordingConnection();

        ob_start();
        try {
            $migration = include $file;
        } finally {
            ob_end_clean();
        }

        $this->assertInstanceOf(\Migration::class, $migration, basename($file).' must return a Migration.');

        // Old migrations raise PHP 8 warnings on their own data (a missing
        // array key); they ran long ago and are not what this test checks.
        set_error_handler(fn (): bool => true, E_WARNING | E_NOTICE | E_DEPRECATED);
        try {
            $migration->up();
        } finally {
            restore_error_handler();
        }

        foreach ($con->statements as [$method, $sql, $values]) {
            $this->assertSame(
                QueryPlaceholders::count($sql),
                count($values),
                sprintf("%s: %s() binds %d value(s) to a statement with %d placeholder(s):\n%s", basename($file), $method, count($values), QueryPlaceholders::count($sql), trim($sql)),
            );
        }
    }

    /**
     * A Mysql stand-in that records every statement and answers as an empty
     * database would.
     */
    private static function recordingConnection(): \Mysql
    {
        if (! class_exists('Mysql', false)) {
            eval(<<<'PHP'
                class Mysql
                {
                    /** @var list<array{string, string, array<mixed>}> */
                    public array $statements = [];

                    private ?PDO $pdo = null;

                    /** An empty SQLite database, for the migrations that go through SchemaHelper. */
                    public function getPdo(): PDO
                    {
                        return $this->pdo ??= new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    }

                    public function getSchemaHelper(): SchemaHelper
                    {
                        return new SchemaHelper($this->getPdo());
                    }

                    public function __call(string $method, array $arguments): mixed
                    {
                        $sql = is_string($arguments[0] ?? null) ? $arguments[0] : '';
                        $values = is_array($arguments[1] ?? null) ? $arguments[1] : [];

                        if (in_array(strtolower($method), ['insert', 'update', 'delete', 'select', 'select_all', 'select_all_conparametros', 'delete_conparametros'], true)) {
                            $this->statements[] = [$method, $sql, $values];
                        }

                        return match (true) {
                            str_starts_with(strtolower($method), 'select') => [],
                            strtolower($method) === 'insert' => 1,
                            default => true,
                        };
                    }
                }
                PHP);
        }

        require_once __DIR__.'/../../../Librerias/core/Migration.php';

        return new \Mysql();
    }
}
