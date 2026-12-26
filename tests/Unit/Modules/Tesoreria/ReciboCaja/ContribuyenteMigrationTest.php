<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use mysqli;
use PHPUnit\Framework\TestCase;
use SchemaHelper;
use Tests\Unit\ThrowawayDatabase;

/**
 * La migración …000121 agrega `contribuyente` y alarga el concepto sin tocar los
 * recibos que ya están, y se puede volver a correr.
 */
final class ContribuyenteMigrationTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_keeps_the_receipts_and_can_run_twice(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos float NOT NULL, descripcion varchar(100) NOT NULL) DEFAULT CHARSET=latin1');
        $con->query("INSERT INTO tesoreciboscaja VALUES (12, 'Año 2026')");

        $this->migrate($con);
        $this->migrate($con);

        $con->query("INSERT INTO tesoreciboscaja (id_recibos, descripcion) VALUES (13, '".str_repeat('x', 500)."')");
        $this->assertSame([['12', 'Año 2026', ''], ['13', str_repeat('x', 500), '']], $con->query('SELECT * FROM tesoreciboscaja ORDER BY id_recibos')->fetch_all());
    }

    private function migrate(mysqli $con): void
    {
        $root = dirname(__DIR__, 5);
        require_once $root.'/Librerias/core/SchemaHelper.php';
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $db)
            {
            }

            /** @param list<mixed> $values */
            public function select(string $sql, array $values): array
            {
                return $this->db->execute_query($sql, $values)->fetch_assoc() ?? [];
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }
        };
        $source = (string) file_get_contents($root.'/Database/Migraciones/2026_12_25_000121_add_contribuyente_tesoreciboscaja.php');
        $source = str_replace('new class($con) extends Migration {', 'new class($con, $schema) { public function __construct(private $con, private $schema) {}', substr($source, 5), $count);
        $this->assertSame(1, $count);

        (static fn ($con, $schema) => eval($source))($legacy, new SchemaHelper($this->throwawayConnection()->getPdo()))->up();
    }
}
