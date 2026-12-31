<?php

declare(strict_types=1);

namespace Tests\Unit;

use mysqli;
use SchemaHelper;

/** Runs up() of a migration of Database/Migraciones on the throwaway database. */
trait RunsMigration
{
    private function migrate(mysqli $con, string $migration): void
    {
        $root = dirname(__DIR__, 2);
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
            public function select_all(string $sql, array $values): array
            {
                return $this->db->execute_query($sql, $values)->fetch_all(MYSQLI_ASSOC);
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }
        };
        $source = (string) file_get_contents($root.'/Database/Migraciones/'.$migration.'.php');
        $source = str_replace('new class($con) extends Migration {', 'new class($con, $schema) { public function __construct(private $con, private $schema) {}', substr($source, 5), $count);
        $this->assertSame(1, $count);

        (static fn ($con, $schema) => eval($source))($legacy, new SchemaHelper($this->throwawayConnection()->getPdo()))->up();
    }
}
