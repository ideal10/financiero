<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

/**
 * Runs the Database/Central migrations against the central DB, tracked in
 * its own `migrations` table. Kept apart from the per-tenant Migrator
 * (Librerias/core/Migrator.php), which runs Database/Migraciones against
 * each tenant DB. No transactions: MySQL commits every DDL statement
 * implicitly, so a failed batch is recorded up to the last migration that
 * succeeded.
 */
final class CentralMigrator
{
    public function __construct(private readonly PDO $db, private readonly string $path)
    {
        $this->db->exec('CREATE TABLE IF NOT EXISTS migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    /**
     * @return list<string> the migrations run
     */
    public function migrate(): array
    {
        $pending = array_values(array_diff($this->files(), $this->ran()));
        if ($pending === []) {
            return [];
        }

        $batch = (int) $this->db->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn() + 1;
        $insert = $this->db->prepare('INSERT INTO migrations (migration, batch) VALUES (?, ?)');

        foreach ($pending as $name) {
            $this->load($name)->up($this->db);
            $insert->execute([$name, $batch]);
        }

        return $pending;
    }

    /**
     * @return list<string> the migrations of the last batch rolled back
     */
    public function rollback(): array
    {
        $names = $this->db->query('SELECT migration FROM migrations WHERE batch = (SELECT MAX(batch) FROM migrations) ORDER BY id DESC')
            ->fetchAll(PDO::FETCH_COLUMN);
        $delete = $this->db->prepare('DELETE FROM migrations WHERE migration = ?');

        foreach ($names as $name) {
            if (is_file($this->path.'/'.$name)) {
                $this->load($name)->down($this->db);
            }
            $delete->execute([$name]);
        }

        return $names;
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $files = array_map(basename(...), glob($this->path.'/*.php') ?: []);
        sort($files);

        return $files;
    }

    /**
     * @return list<string>
     */
    private function ran(): array
    {
        return $this->db->query('SELECT migration FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    }

    private function load(string $name): CentralMigration
    {
        $migration = require $this->path.'/'.$name;

        if (! $migration instanceof CentralMigration) {
            throw new RuntimeException("Central migration {$name} must return a ".CentralMigration::class.' instance.');
        }

        return $migration;
    }
}
