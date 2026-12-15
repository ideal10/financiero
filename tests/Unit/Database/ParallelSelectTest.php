<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use App\Database\ParallelSelect;
use Closure;
use mysqli;
use mysqli_sql_exception;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

final class ParallelSelectTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_writes_each_parameter_escaped_and_quoted_in_place_of_its_marker(): void
    {
        $con = $this->throwawayDatabase();

        $this->assertSame(
            "SELECT 'why?', `odd?` /* ? */ FROM t WHERE a = '1' AND b = 'it\\'s' AND c = NULL -- ?\n",
            ParallelSelect::inline($con, "SELECT 'why?', `odd?` /* ? */ FROM t WHERE a = ? AND b = ? AND c = ? -- ?\n", [1, "it's", null]),
        );
    }

    public function test_it_refuses_a_parameter_count_that_does_not_match_the_markers(): void
    {
        $con = $this->throwawayDatabase();

        $this->expectException(RuntimeException::class);

        ParallelSelect::inline($con, 'SELECT ? FROM t', []);
    }

    public function test_it_returns_each_querys_rows_in_the_order_given_whatever_order_they_finish_in(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE t (code VARCHAR(10), amount DOUBLE)');
        $con->query("INSERT INTO t VALUES ('a', 1.5), ('b', 2), ('b', 3)");
        $open = $this->opener();

        $rows = ParallelSelect::run([
            ['connect' => $open, 'sql' => 'SELECT code, SUM(amount) AS total FROM t WHERE SLEEP(0.2) = 0 AND code = ? GROUP BY code', 'parameters' => ['a']],
            ['connect' => $open, 'sql' => 'SELECT code, SUM(amount) AS total FROM t WHERE code = ? GROUP BY code', 'parameters' => ['b']],
            ['connect' => $open, 'sql' => "SELECT code FROM t WHERE code = 'z'"],
        ], connections: 2);

        $this->assertSame([[['code' => 'a', 'total' => '1.5']], [['code' => 'b', 'total' => '5']], []], $rows);
    }

    public function test_nothing_to_run_gives_no_rows(): void
    {
        $this->assertSame([], ParallelSelect::run([]));
    }

    public function test_a_failing_query_fails_the_run(): void
    {
        $this->throwawayDatabase();
        $open = $this->opener();

        $this->expectException(mysqli_sql_exception::class);

        ParallelSelect::run([
            ['connect' => $open, 'sql' => 'SELECT 1'],
            ['connect' => $open, 'sql' => 'SELECT * FROM missing_table'],
        ]);
    }

    /**
     * Opens a new connection to the throwaway database each time.
     *
     * @return Closure(): mysqli
     */
    private function opener(): Closure
    {
        return fn (): mysqli => new mysqli(
            (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
            (string) $this->database,
            (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
        );
    }
}
