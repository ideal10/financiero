<?php

declare(strict_types=1);

namespace App\Database;

use App\Query;
use mysqli;
use Throwable;

/**
 * Adds the columns a table lacks. The migrations run when somebody signs in,
 * and a message from AMS, or somebody signed in since before an update, may
 * come first: what they write checks its columns here, with the same
 * definition its migration uses.
 *
 * DDL ends an open transaction, so this goes before it.
 */
final class MissingColumns
{
    /**
     * @param  array<string, string>  $columns  name => type
     */
    public static function add(mysqli $connection, string $table, array $columns): void
    {
        $missing = fn (): array => array_diff_key($columns, array_flip(array_column(Query::select($connection, "SHOW COLUMNS FROM {$table}"), 'Field')));

        foreach ($missing() as $column => $type) {
            try {
                Query::execute($connection, "ALTER TABLE {$table} ADD COLUMN {$column} {$type}");
            } catch (Throwable $e) {
                // Another request may have added it meanwhile.
                if (isset($missing()[$column])) {
                    throw $e;
                }
            }
        }
    }
}
