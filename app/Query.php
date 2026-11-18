<?php

declare(strict_types=1);

namespace App;

use mysqli;
use mysqli_result;
use mysqli_stmt;
use RuntimeException;

/**
 * Prepared statements over a mysqli connection, binding every parameter as a
 * string. Use it instead of interpolating request values into SQL.
 */
final class Query
{
    /**
     * Runs a SELECT and returns its rows as associative arrays.
     *
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     *
     * @throws RuntimeException when the statement cannot be prepared or run
     */
    public static function select(mysqli $connection, string $sql, array $parameters = []): array
    {
        $result = self::run($connection, $sql, $parameters)->get_result();

        return $result instanceof mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Runs an INSERT, UPDATE or DELETE and returns the affected row count.
     *
     * @param  list<scalar|null>  $parameters
     *
     * @throws RuntimeException when the statement cannot be prepared or run
     */
    public static function execute(mysqli $connection, string $sql, array $parameters = []): int
    {
        return (int) self::run($connection, $sql, $parameters)->affected_rows;
    }

    /**
     * @param  list<scalar|null>  $parameters
     */
    private static function run(mysqli $connection, string $sql, array $parameters): mysqli_stmt
    {
        $statement = $connection->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Could not prepare the query: '.$connection->error);
        }

        if ($parameters !== []) {
            $values = array_map(fn (mixed $value): ?string => $value === null ? null : (string) $value, $parameters);
            $statement->bind_param(str_repeat('s', count($values)), ...$values);
        }

        if (! $statement->execute()) {
            throw new RuntimeException('Could not run the query: '.$statement->error);
        }

        return $statement;
    }
}
