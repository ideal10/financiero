<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use App\Database\StringBindingConnection;
use DateTimeImmutable;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

final class StringBindingConnectionTest extends TestCase
{
    public function test_every_value_binds_as_a_string_or_null_like_app_query(): void
    {
        $connection = new StringBindingConnection(fn () => null, 'tenant');
        $statement = new class () extends PDOStatement {
            /** @var list<array{int|string, mixed, int}> */
            public array $bound = [];

            public function bindValue(int|string $param, mixed $value, int $type = PDO::PARAM_STR): bool
            {
                $this->bound[] = [$param, $value, $type];

                return true;
            }
        };

        $connection->bindValues($statement, $connection->prepareBindings([7, 1.5, '007', true, false, null, new DateTimeImmutable('2024-01-02 03:04:05')]));

        $this->assertSame([
            [1, '7', PDO::PARAM_STR],
            [2, '1.5', PDO::PARAM_STR],
            [3, '007', PDO::PARAM_STR],
            [4, '1', PDO::PARAM_STR],
            [5, '', PDO::PARAM_STR],
            [6, null, PDO::PARAM_NULL],
            [7, '2024-01-02 03:04:05', PDO::PARAM_STR],
        ], $statement->bound);
    }

    public function test_named_parameters_keep_their_names(): void
    {
        $connection = new StringBindingConnection(fn () => null, 'tenant');
        $statement = new class () extends PDOStatement {
            /** @var list<int|string> */
            public array $names = [];

            public function bindValue(int|string $param, mixed $value, int $type = PDO::PARAM_STR): bool
            {
                $this->names[] = $param;

                return true;
            }
        };

        $connection->bindValues($statement, [':vigencia' => 2024]);

        $this->assertSame([':vigencia'], $statement->names);
    }
}
