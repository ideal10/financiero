<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use App\Query;
use Modules\Mipg\AtencionCiudadano\EsquemaRadicacion;
use mysqli;
use PHPUnit\Framework\TestCase;

final class EsquemaRadicacionTest extends TestCase
{
    use FilingTables;

    public function test_the_number_becomes_what_the_type_of_each_filing_says(): void
    {
        $con = $this->filingDatabase(numericKind: true);
        $con->query('ALTER TABLE planacresponsables MODIFY respuesta VARCHAR(300) NOT NULL');
        $con->query('DROP TABLE planarchresponsables');
        foreach ([[1, 3], [2, 5], [3, 99], [4, 3], [4, 5]] as [$number, $type]) {
            $this->insertFiling($con, $number, ['tipor' => $type, 'tipot' => 0]);
            $this->insertResponsible($con, $number, ['tipot' => 0]);
        }
        $this->insertResponsible($con, 77, ['tipot' => 0]);
        $this->insertRow($con, 'planacarchivosad', ['idarchivoad' => 1, 'idradicacion' => 2, 'nomarchivo' => 'a.pdf', 'tipot' => 0]);

        $this->upgrade($con);
        $this->upgrade($con);

        $kinds = fn (string $table, string $order): array => array_column(Query::select($con, "SELECT tipot FROM {$table} ORDER BY {$order}"), 'tipot');
        $this->assertSame(['RA', 'TR', 'RA', 'RA', 'TR'], $kinds('planacradicacion', 'id'));
        $this->assertSame(['RA', 'TR', 'RA', 'RA', 'RA', 'RA'], $kinds('planacresponsables', 'codigo'));
        $this->assertSame(['TR'], $kinds('planacarchivosad', 'idarchivoad'));
        $this->assertSame('varchar(1000)', $this->column($con, 'planacresponsables', 'respuesta'));
        $this->assertSame("enum('RA','TR')", $this->column($con, 'planacresponsables', 'tipot'));
        $this->assertSame([], Query::select($con, 'SELECT * FROM planarchresponsables'));
    }

    public function test_a_database_that_is_right_keeps_its_data(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 1, ['tipor' => 3, 'tipot' => 'TR']);

        $this->upgrade($con);

        $this->assertSame([['tipot' => 'TR']], Query::select($con, 'SELECT tipot FROM planacradicacion'));
    }

    private function column(mysqli $con, string $table, string $column): string
    {
        return (string) Query::select($con, "SHOW COLUMNS FROM {$table} LIKE '{$column}'")[0]['Type'];
    }

    private function upgrade(mysqli $con): void
    {
        (new EsquemaRadicacion(new class ($con) {
            public function __construct(private readonly mysqli $con)
            {
            }

            /** @param list<mixed> $values */
            public function select(string $sql, array $values = []): array
            {
                return Query::select($this->con, $sql, $values)[0] ?? [];
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): bool
            {
                Query::execute($this->con, $sql, $values);

                return true;
            }
        }))->upgrade();
    }
}
