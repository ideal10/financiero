<?php

declare(strict_types=1);

namespace App\Database;

use DateTimeInterface;
use Illuminate\Database\MySqlConnection;
use PDO;

/**
 * The tenant and central connections of illuminate/database, binding every
 * parameter as App\Query does (mysqli `bind_param('s…')`): as a string, or
 * NULL. Illuminate binds an int as PDO::PARAM_INT and a bool as 0/1, which
 * makes MySQL compare numerically: `codigo = 7` then matches `'007'`, and
 * `codigo = false` matches `'0'` instead of `''`. A query moved from
 * App\Query to the builder must match the same rows for the same arguments.
 */
final class StringBindingConnection extends MySqlConnection
{
    /**
     * Dates are formatted like Illuminate does; bools stay bools, so they
     * bind as mysqli does ('1' and '').
     *
     * @param  array<int|string, mixed>  $bindings
     * @return array<int|string, mixed>
     */
    public function prepareBindings(array $bindings): array
    {
        $format = $this->getQueryGrammar()->getDateFormat();

        return array_map(fn (mixed $value): mixed => $value instanceof DateTimeInterface ? $value->format($format) : $value, $bindings);
    }

    /**
     * @param  \PDOStatement  $statement
     * @param  array<int|string, mixed>  $bindings
     */
    public function bindValues($statement, $bindings): void
    {
        foreach ($bindings as $key => $value) {
            $statement->bindValue(
                is_string($key) ? $key : $key + 1,
                $value === null || is_resource($value) ? $value : (string) $value,
                match (true) {
                    $value === null => PDO::PARAM_NULL,
                    is_resource($value) => PDO::PARAM_LOB,
                    default => PDO::PARAM_STR,
                },
            );
        }
    }
}
