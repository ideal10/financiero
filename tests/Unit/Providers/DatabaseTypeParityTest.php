<?php

declare(strict_types=1);

namespace Tests\Unit\Providers;

use App\Providers\DatabaseServiceProvider;
use App\Query;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * A query moved from App\Query (mysqli, every parameter bound as a string)
 * to illuminate/database must read the same rows, with the same PHP types,
 * and match the same rows for the same parameters. This holds the tenant
 * connection's configuration to that, on a real server.
 */
final class DatabaseTypeParityTest extends TestCase
{
    use ThrowawayDatabase {
        tearDown as dropThrowawayDatabase;
    }

    protected function tearDown(): void
    {
        $this->dropThrowawayDatabase();
        Container::setInstance(null);
    }

    public function test_rows_read_the_same_values_and_types_as_app_query(): void
    {
        [$con, $db] = $this->connections();

        $sql = 'SELECT * FROM tipos ORDER BY id';
        $legacy = Query::select($con, $sql);

        $this->assertSame($legacy, array_map(fn (object $row): array => (array) $row, $db->select($sql)));
        $this->assertSame($legacy, $db->table('tipos')->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all());
        $this->assertSame('-12.50', $legacy[1]['decimal'], 'sanity: mysqli reads DECIMAL as a string');
    }

    public function test_aggregates_read_the_same_values_and_types_as_app_query(): void
    {
        [$con, $db] = $this->connections();

        $sql = 'SELECT SUM(`decimal`) AS total, COUNT(*) AS filas, AVG(entero) AS promedio, MAX(fecha) AS ultima FROM tipos';

        $this->assertSame(Query::select($con, $sql), array_map(fn (object $row): array => (array) $row, $db->select($sql)));
        $this->assertSame((string) Query::select($con, 'SELECT COUNT(*) AS c FROM tipos')[0]['c'], (string) $db->table('tipos')->count());
    }

    /**
     * @return iterable<string, array{string, list<mixed>}>
     */
    public static function comparisons(): iterable
    {
        yield 'int against a varchar with leading zeros' => ['codigo = ?', [7]];
        yield 'numeric string against a varchar with leading zeros' => ['codigo = ?', ['7']];
        yield 'int against an int column' => ['entero = ?', [15]];
        yield 'string against an int column' => ['entero = ?', ['15']];
        yield 'float against a decimal' => ['`decimal` = ?', [-12.5]];
        yield 'string date range' => ['fecha BETWEEN ? AND ?', ['2024-01-01', '2024-12-31']];
        yield 'int against a text code with letters' => ['codigo = ?', [0]];
        yield 'like' => ['texto LIKE ?', ['%ñ%']];
        yield 'null' => ['nulo <=> ?', [null]];
        yield 'bool true' => ['entero = ?', [true]];
        yield 'bool false against a varchar' => ['nulo = ?', [false]];
    }

    /**
     * @param  list<mixed>  $parameters
     */
    #[DataProvider('comparisons')]
    public function test_parameters_match_the_same_rows_as_app_query(string $where, array $parameters): void
    {
        [$con, $db] = $this->connections();

        $sql = "SELECT id FROM tipos WHERE {$where} ORDER BY id";
        $legacy = array_column(Query::select($con, $sql, $parameters), 'id');

        $this->assertSame($legacy, array_column(array_map(fn (object $row): array => (array) $row, $db->select($sql, $parameters)), 'id'));
        $this->assertSame($legacy, $db->table('tipos')->whereRaw($where, $parameters)->orderBy('id')->pluck('id')->all());
    }

    /**
     * @return array{\mysqli, Connection}
     */
    private function connections(): array
    {
        $con = $this->throwawayDatabase();
        $con->query(<<<'SQL'
            CREATE TABLE tipos (
                id INT PRIMARY KEY,
                entero INT,
                grande BIGINT,
                pequeno TINYINT,
                `decimal` DECIMAL(18,2),
                doble DOUBLE,
                fecha DATE,
                momento DATETIME,
                codigo VARCHAR(10),
                texto TEXT,
                nulo VARCHAR(10)
            ) DEFAULT CHARSET=utf8
            SQL);
        $con->query(<<<'SQL'
            INSERT INTO tipos VALUES
                (1, 15, 9007199254740993, 1, 1234567.89, 0.1, '2024-03-31', '2024-03-31 23:59:59', '007', 'Ñandú', NULL),
                (2, -3, -1, 0, -12.50, 1e20, '2023-12-31', '2023-12-31 00:00:00', '7', 'cafe', 'x'),
                (3, 0, 0, NULL, 0.00, NULL, '2024-07-01', NULL, 'A1', '', ''),
                (4, NULL, NULL, 127, NULL, -2.5, NULL, '2024-01-01 08:00:00', '0', 'año', NULL)
            SQL);

        DatabaseServiceProvider::bindParametersAsStrings();
        $capsule = new Capsule(new Container());
        $capsule->addConnection(DatabaseServiceProvider::connectionConfig([
            'host' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'port' => (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'database' => (string) $this->database,
            'username' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'password' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ]), 'tenant');

        return [$con, $capsule->getConnection('tenant')];
    }
}
