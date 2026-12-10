<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use App\Database\QueryPlaceholders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QueryPlaceholdersTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int}>
     */
    public static function statements(): iterable
    {
        yield 'no parameters' => ['ALTER TABLE t ADD COLUMN IF NOT EXISTS a INT NOT NULL', 0];
        yield 'positional' => ['INSERT INTO t (a, b) VALUES (?, ?)', 2];
        yield 'named' => ['UPDATE t SET a = :a WHERE id = :id', 2];
        yield 'single-quoted marker' => ["SELECT * FROM t WHERE a = 'why?' AND b = ?", 1];
        yield 'escaped quote' => ["SELECT 'it\\'s ?' FROM t WHERE a = ?", 1];
        yield 'doubled quote' => ["SELECT 'it''s ?', ? FROM t", 1];
        yield 'double-quoted marker' => ['SELECT "a ? b" FROM t', 0];
        yield 'backtick identifier' => ['SELECT `odd?col` FROM t WHERE id = ?', 1];
        yield 'block comment' => ['SELECT /* :ignored ? */ a FROM t WHERE id = :id', 1];
        yield 'line comments' => ["SELECT a -- what ?\nFROM t # and :this\nWHERE id = ?", 1];
        yield 'time literal and assignment' => ["SET @x := 1; SELECT '10:30', a::text FROM t", 0];
    }

    #[DataProvider('statements')]
    public function test_it_counts_the_parameters_pdo_binds(string $sql, int $expected): void
    {
        $this->assertSame($expected, QueryPlaceholders::count($sql));
    }
}
