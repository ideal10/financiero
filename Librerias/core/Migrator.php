<?php

require_once __DIR__ . '/DbDialect.php';
require_once __DIR__ . '/SchemaHelper.php';
require_once __DIR__ . '/Migration.php';

class Migrator
{
    /** @var Mysql */
    private $con;
    /** @var DbDialect */
    private $dialect;
    /** @var SchemaHelper */
    private $schema;
    /** @var string */
    private $migrationsPath;
    /** @var string */
    private $dbName;
    /** @var string */
    private $logDir;

    public function __construct(?Mysql $con = null, ?string $dbName = null)
    {
        $this->con = $con ?: new Mysql();
        $pdo = $this->con->getPdo();
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('No existe una conexión PDO válida para ejecutar migraciones.');
        }

        $this->dialect = new DbDialect($pdo);
        $this->schema = new SchemaHelper($pdo, $this->dialect);
        $this->dbName = $dbName ?: $this->dialect->currentDatabaseName();

        $rootPath = dirname(__DIR__, 2);
        $this->migrationsPath = $rootPath . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'Migraciones';
        $this->logDir = $rootPath . DIRECTORY_SEPARATOR . 'logs';

        if (!is_dir($this->migrationsPath)) {
            @mkdir($this->migrationsPath, 0775, true);
        }
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0775, true);
        }

        $this->createMigrationsTable();
    }

    /**
     * Ejecuta todas las migraciones pendientes de forma segura para invocarse desde Login::login().
     *
     * @param bool $throwOnError false en el flujo HTTP de login para no interrumpir la vista.
     * @return array{executed: string[], skipped_locked: bool, failed: array|null}
     */
    public function migrate(bool $throwOnError = false): array
    {
        $result = [
            'executed' => [],
            'skipped_locked' => false,
            'failed' => null,
        ];

        // 1. Fast-path: sin migraciones pendientes, retornar sin adquirir candados.
        $pending = $this->getPendingMigrations();
        if (empty($pending)) {
            return $result;
        }

        // 2. Candado no bloqueante por BD (archivo + motor) contra peticiones concurrentes al login.
        $lockName = 'migrator_' . $this->dbName;
        $lockFileHandle = $this->acquireFileLock($lockName);
        if ($lockFileHandle === false) {
            $result['skipped_locked'] = true;
            return $result;
        }

        $dbLockAcquired = $this->dialect->acquireLock($lockName);
        if (!$dbLockAcquired) {
            $this->releaseFileLock($lockFileHandle);
            $result['skipped_locked'] = true;
            return $result;
        }

        try {
            // Evitar cortes si el navegador cancela la petición y limitar esperas de Metadata Locks.
            @ignore_user_abort(true);
            @set_time_limit(120);
            $this->dialect->applySafeTimeouts(10);

            // Re-verificar pendientes una vez adquirido el candado.
            $pending = $this->getPendingMigrations();
            if (empty($pending)) {
                return $result;
            }

            $batch = $this->getNextBatchNumber();

            foreach ($pending as $migrationName) {
                $t0 = microtime(true);
                $filePath = $this->migrationsPath . DIRECTORY_SEPARATOR . $migrationName;
                $useTx = false;

                try {
                    // Capturar cualquier salida accidental (espacios antes de <?php) para no afectar headers.
                    ob_start();
                    $migration = $this->loadMigration($filePath);

                    $missing = $this->schema->missingTables($migration->requiresTables());
                    if (!empty($missing)) {
                        throw new RuntimeException(
                            'Tablas requeridas inexistentes: ' . implode(', ', $missing)
                        );
                    }

                    $useTx = $this->dialect->supportsTransactionalDdl() || $migration->usesTransaction();
                    if ($useTx) {
                        $this->con->beginTransaction();
                    }

                    $migration->up();
                    $this->recordMigration($migrationName, $batch);

                    if ($useTx && $this->con->inTransaction()) {
                        $this->con->commit();
                    }

                    ob_end_clean();

                    $ms = (int)round((microtime(true) - $t0) * 1000);
                    $result['executed'][] = $migrationName;
                    $this->log('INFO', "OK {$migrationName} (batch {$batch}, {$ms} ms)");
                } catch (\Throwable $e) {
                    if (ob_get_level() > 0) {
                        ob_end_clean();
                    }
                    if ($useTx && $this->con->inTransaction()) {
                        try {
                            $this->con->rollBack();
                        } catch (\Throwable) {
                            // Ignorar si hubo commit implícito previo.
                        }
                    }

                    $ms = (int)round((microtime(true) - $t0) * 1000);
                    $this->log('ERROR', "FAIL {$migrationName} ({$ms} ms): " . $e->getMessage());

                    $result['failed'] = [
                        'migration' => $migrationName,
                        'error' => $e->getMessage(),
                    ];

                    if ($throwOnError) {
                        throw $e;
                    }
                    // Detener el lote para esta BD respetando el orden de dependencias.
                    break;
                }
            }
        } finally {
            $this->dialect->releaseLock($lockName);
            $this->releaseFileLock($lockFileHandle);
        }

        return $result;
    }

    /**
     * Revierte la última tanda (batch) de migraciones ejecutadas.
     *
     * @return string[]
     */
    public function rollbackLastBatch(): array
    {
        $batch = $this->getLastBatchNumber();
        if ($batch === null) {
            return [];
        }

        $rows = $this->con->select_all(
            'SELECT migration FROM migrations WHERE batch = ? ORDER BY id DESC',
            [$batch]
        );
        if (empty($rows)) {
            return [];
        }

        $this->dialect->applySafeTimeouts(10);
        $rolledBack = [];

        foreach ($rows as $row) {
            $migrationName = $row['migration'];
            $filePath = $this->migrationsPath . DIRECTORY_SEPARATOR . $migrationName;

            if (!is_file($filePath)) {
                $this->con->delete('DELETE FROM migrations WHERE migration = ? AND batch = ?', [$migrationName, $batch]);
                continue;
            }

            $useTx = false;
            try {
                ob_start();
                $migration = $this->loadMigration($filePath);
                $useTx = $this->dialect->supportsTransactionalDdl() || $migration->usesTransaction();
                if ($useTx) {
                    $this->con->beginTransaction();
                }

                $migration->down();
                $this->con->delete('DELETE FROM migrations WHERE migration = ? AND batch = ?', [$migrationName, $batch]);

                if ($useTx && $this->con->inTransaction()) {
                    $this->con->commit();
                }
                ob_end_clean();

                $rolledBack[] = $migrationName;
                $this->log('INFO', "ROLLBACK {$migrationName} (batch {$batch})");
            } catch (\Throwable $e) {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                if ($useTx && $this->con->inTransaction()) {
                    try {
                        $this->con->rollBack();
                    } catch (\Throwable) {
                        // Ignorar si hubo commit implícito previo.
                    }
                }
                $this->log('ERROR', "ROLLBACK FAIL {$migrationName}: " . $e->getMessage());
                break;
            }
        }

        return $rolledBack;
    }

    /**
     * Revierte todas las migraciones y luego las ejecuta de nuevo.
     *
     * @return array
     */
    public function refresh(): array
    {
        $rolledBack = [];
        while (true) {
            $batchRolled = $this->rollbackLastBatch();
            if (empty($batchRolled)) {
                break;
            }
            $rolledBack = array_merge($rolledBack, $batchRolled);
        }

        $migrateResult = $this->migrate();

        return [
            'rolled_back' => $rolledBack,
            'migrated' => $migrateResult['executed'],
            'failed' => $migrateResult['failed'],
        ];
    }

    /**
     * Devuelve el estado de todas las migraciones (archivo y si ya se ejecutó).
     *
     * @return array
     */
    public function status(): array
    {
        $files = $this->getMigrationFiles();
        $ran = $this->getRanMigrations();

        $status = [];
        foreach ($files as $file) {
            $status[] = [
                'migration' => $file,
                'ran' => in_array($file, $ran, true),
            ];
        }

        return $status;
    }

    private function createMigrationsTable(): void
    {
        if ($this->schema->tableExists('migrations')) {
            return;
        }

        switch ($this->dialect->driver()) {
            case 'pgsql':
                $sql = "CREATE TABLE IF NOT EXISTS migrations (
                    id SERIAL PRIMARY KEY,
                    migration VARCHAR(255) NOT NULL UNIQUE,
                    batch INTEGER NOT NULL
                )";
                break;
            case 'sqlite':
                $sql = "CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration TEXT NOT NULL UNIQUE,
                    batch INTEGER NOT NULL
                )";
                break;
            case 'sqlsrv':
                $sql = "IF OBJECT_ID('migrations', 'U') IS NULL
                    CREATE TABLE migrations (
                        id INT IDENTITY(1,1) PRIMARY KEY,
                        migration NVARCHAR(255) NOT NULL UNIQUE,
                        batch INT NOT NULL
                    )";
                break;
            default:
                $sql = "CREATE TABLE IF NOT EXISTS migrations (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    migration VARCHAR(255) NOT NULL UNIQUE,
                    batch INT UNSIGNED NOT NULL
                ) ENGINE=InnoDB";
        }

        $this->con->executeDdl($sql);
    }

    private function recordMigration(string $migrationName, int $batch): void
    {
        $exists = $this->con->select('SELECT id FROM migrations WHERE migration = ?', [$migrationName]);
        if (!empty($exists)) {
            return;
        }
        $this->con->insert('INSERT INTO migrations (migration, batch) VALUES (?, ?)', [$migrationName, $batch]);
    }

    /**
     * @return string[]
     */
    private function getPendingMigrations(): array
    {
        $files = $this->getMigrationFiles();
        $ran = $this->getRanMigrations();
        return array_values(array_diff($files, $ran));
    }

    /**
     * @return string[]
     */
    private function getRanMigrations(): array
    {
        $this->createMigrationsTable();
        $rows = $this->con->select_all('SELECT migration FROM migrations ORDER BY id ASC');
        return array_column($rows, 'migration');
    }

    /**
     * @return string[]
     */
    private function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }

        $files = glob($this->migrationsPath . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $files = array_map(basename(...), $files);
        sort($files);

        return $files;
    }

    /**
     * Migrations run from the login page, before its headers are sent: any
     * text a migration file prints (e.g. whitespace before `<?php`) is
     * discarded so it cannot break the response.
     */
    private function loadMigration(string $filePath): Migration
    {
        $con = $this->con;
        $schema = $this->schema;
        ob_start();
        try {
            /** @var Migration $migration */
            $migration = include $filePath;
        } finally {
            ob_end_clean();
        }

        if (!$migration instanceof Migration) {
            throw new RuntimeException(
                "La migración en el archivo {$filePath} debe devolver una instancia de Migration."
            );
        }

        $migration->setSchema($this->schema);
        return $migration;
    }

    private function getNextBatchNumber(): int
    {
        $this->createMigrationsTable();
        $row = $this->con->select('SELECT MAX(batch) AS max_batch FROM migrations');
        return (int)($row['max_batch'] ?? 0) + 1;
    }

    private function getLastBatchNumber(): ?int
    {
        $this->createMigrationsTable();
        $row = $this->con->select('SELECT MAX(batch) AS max_batch FROM migrations');
        if (empty($row) || $row['max_batch'] === null) {
            return null;
        }
        return (int)$row['max_batch'];
    }

    private function acquireFileLock(string $lockName)
    {
        $path = $this->logDir . DIRECTORY_SEPARATOR . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $lockName) . '.lock';
        $fp = @fopen($path, 'c');
        if ($fp === false) {
            return false;
        }
        if (!flock($fp, LOCK_EX | LOCK_NB)) {
            fclose($fp);
            return false;
        }
        return $fp;
    }

    private function releaseFileLock($fp): void
    {
        if (is_resource($fp)) {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    private function log(string $level, string $message): void
    {
        $line = sprintf("[%s] [%s] [%s] %s\n", date('Y-m-d H:i:s'), $level, $this->dbName, $message);
        @file_put_contents(
            $this->logDir . DIRECTORY_SEPARATOR . 'migrations_' . date('Ymd') . '.log',
            $line,
            FILE_APPEND | LOCK_EX
        );
    }
}
