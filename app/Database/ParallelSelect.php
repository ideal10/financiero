<?php

declare(strict_types=1);

namespace App\Database;

use Closure;
use mysqli;
use mysqli_result;
use RuntimeException;

/**
 * Runs several SELECTs at the same time, each on a connection of its own,
 * so a report whose queries each scan a large table waits for the slowest
 * one instead of for all of them in turn. MariaDB runs each query on one
 * core; this puts the others to work.
 *
 * mysqli runs asynchronous queries only as plain text, not as prepared
 * statements, so each parameter is escaped for its connection and written
 * into the SQL as a quoted string: the same values Query binds, every one
 * as a string.
 *
 *     $rows = ParallelSelect::run([
 *         ['connect' => $open, 'sql' => 'SELECT ... WHERE fecha BETWEEN ? AND ?', 'parameters' => [$from, $to]],
 *         ['connect' => $open, 'sql' => 'SELECT ...'],
 *     ]);
 *     // $rows[0], $rows[1]: the rows of each query, in the order given
 */
final class ParallelSelect
{
    /** How many queries run at once unless the caller says otherwise. */
    public const int DEFAULT_CONNECTIONS = 8;

    /** How long one wait for an answer lasts before checking again, in seconds. */
    private const int POLL_SECONDS = 1;

    /**
     * Each query comes with a function that opens a new connection for it,
     * which is closed once the query is answered.
     *
     * @param  list<array{connect: Closure(): mysqli, sql: string, parameters?: list<scalar|null>}>  $queries
     * @param  int  $connections  the most queries running at once
     * @return list<list<array<string, mixed>>> the rows of each query, as associative arrays, in the order of $queries
     *
     * @throws RuntimeException when a query fails
     */
    public static function run(array $queries, int $connections = self::DEFAULT_CONNECTIONS): array
    {
        $waiting = array_keys($queries);
        /** @var array<int, mysqli> $running */
        $running = [];
        /** @var array<int, list<array<string, mixed>>> $rows */
        $rows = [];

        try {
            while ($waiting !== [] || $running !== []) {
                while ($waiting !== [] && count($running) < max(1, $connections)) {
                    $index = array_shift($waiting);
                    $query = $queries[$index];
                    $connection = ($query['connect'])();
                    $connection->query(self::inline($connection, $query['sql'], $query['parameters'] ?? []), MYSQLI_ASYNC);
                    $running[$index] = $connection;
                }

                $answered = $errors = $rejected = array_values($running);
                if (mysqli_poll($answered, $errors, $rejected, self::POLL_SECONDS) === false) {
                    throw new RuntimeException('Could not wait for the queries.');
                }

                foreach ($answered as $connection) {
                    $index = (int) array_search($connection, $running, true);
                    $result = $connection->reap_async_query();
                    if ($result === false) {
                        throw new RuntimeException('Could not run the query: '.$connection->error);
                    }
                    $rows[$index] = $result instanceof mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : [];
                    unset($running[$index]);
                    $connection->close();
                }
            }
        } finally {
            foreach ($running as $connection) {
                $connection->close();
            }
        }

        return array_map(fn (int $index): array => $rows[$index], array_keys($queries));
    }

    /**
     * $sql with each `?` outside quotes, quoted identifiers and comments
     * replaced by its parameter, escaped for $connection and quoted (NULL
     * for null).
     *
     * @param  list<scalar|null>  $parameters
     *
     * @throws RuntimeException when the number of markers and parameters differ
     */
    public static function inline(mysqli $connection, string $sql, array $parameters): string
    {
        if (QueryPlaceholders::count($sql) !== count($parameters)) {
            throw new RuntimeException('The query has '.QueryPlaceholders::count($sql).' markers for '.count($parameters).' parameters.');
        }

        $next = 0;

        return (string) preg_replace_callback(
            QueryPlaceholders::QUOTED_OR_MARKER,
            function (array $match) use ($connection, $parameters, &$next): string {
                if ($match[0] !== '?') {
                    return $match[0];
                }
                $value = $parameters[$next++];

                return $value === null ? 'NULL' : "'".$connection->real_escape_string((string) $value)."'";
            },
            $sql,
        );
    }
}
