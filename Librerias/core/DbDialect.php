<?php

class DbDialect
{
    /** @var PDO */
    private $pdo;
    /** @var string */
    private $driver;
    /** @var bool */
    private $isMariaDb = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->driver = strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));

        if ($this->driver === 'mysql') {
            $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
            $this->isMariaDb = stripos($version, 'mariadb') !== false;
        }
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function isMysqlFamily(): bool
    {
        return $this->driver === 'mysql';
    }

    public function isMariaDb(): bool
    {
        return $this->isMariaDb;
    }

    /**
     * MySQL/MariaDB ejecutan commit implícito ante sentencias DDL;
     * PostgreSQL, SQLite y SQL Server soportan DDL transaccional.
     */
    public function supportsTransactionalDdl(): bool
    {
        return in_array($this->driver, ['pgsql', 'sqlite', 'sqlsrv'], true);
    }

    public function quoteId(string $identifier): string
    {
        switch ($this->driver) {
            case 'mysql':
                return '`' . str_replace('`', '``', $identifier) . '`';
            case 'sqlsrv':
                return '[' . str_replace(']', ']]', $identifier) . ']';
            default:
                return '"' . str_replace('"', '""', $identifier) . '"';
        }
    }

    /**
     * Configura timeouts cortos en la sesión para impedir bloqueos prolongados por Metadata Locks.
     */
    public function applySafeTimeouts(int $seconds = 10): void
    {
        try {
            switch ($this->driver) {
                case 'mysql':
                    $this->pdo->exec("SET SESSION lock_wait_timeout = {$seconds}");
                    $this->pdo->exec("SET SESSION innodb_lock_wait_timeout = {$seconds}");
                    break;
                case 'pgsql':
                    $this->pdo->exec("SET lock_timeout = '{$seconds}s'");
                    break;
                case 'sqlsrv':
                    $ms = $seconds * 1000;
                    $this->pdo->exec("SET LOCK_TIMEOUT {$ms}");
                    break;
                case 'sqlite':
                    $ms = $seconds * 1000;
                    $this->pdo->exec("PRAGMA busy_timeout = {$ms}");
                    break;
            }
        } catch (\Throwable $e) {
            // Si el usuario BD no posee permisos sobre variables de sesión, continuar.
        }
    }

    /**
     * Adquiere un candado exclusivo no bloqueante (timeout 0) para logins concurrentes.
     */
    public function acquireLock(string $lockName): bool
    {
        $safeName = substr(preg_replace('/[^a-zA-Z0-9_\-]/', '_', $lockName), 0, 60);

        try {
            if ($this->driver === 'mysql') {
                $st = $this->pdo->prepare('SELECT GET_LOCK(?, 0)');
                $st->execute([$safeName]);
                return ((int)$st->fetchColumn()) === 1;
            }

            if ($this->driver === 'pgsql') {
                $st = $this->pdo->prepare('SELECT pg_try_advisory_lock(?)');
                $st->execute([crc32($safeName)]);
                return (bool)$st->fetchColumn();
            }

            if ($this->driver === 'sqlsrv') {
                $st = $this->pdo->prepare(
                    "DECLARE @r INT; EXEC @r = sp_getapplock @Resource = ?, @LockMode = 'Exclusive', @LockOwner = 'Session', @LockTimeout = 0; SELECT @r;"
                );
                $st->execute([$safeName]);
                return ((int)$st->fetchColumn()) >= 0;
            }
        } catch (\Throwable $e) {
            // Si el motor/usuario restringe el lock de BD, el file lock de Migrator actúa como respaldo.
            return true;
        }

        return true;
    }

    public function releaseLock(string $lockName): void
    {
        $safeName = substr(preg_replace('/[^a-zA-Z0-9_\-]/', '_', $lockName), 0, 60);

        try {
            if ($this->driver === 'mysql') {
                $st = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
                $st->execute([$safeName]);
            } elseif ($this->driver === 'pgsql') {
                $st = $this->pdo->prepare('SELECT pg_advisory_unlock(?)');
                $st->execute([crc32($safeName)]);
            } elseif ($this->driver === 'sqlsrv') {
                $st = $this->pdo->prepare("EXEC sp_releaseapplock @Resource = ?, @LockOwner = 'Session'");
                $st->execute([$safeName]);
            }
        } catch (\Throwable $e) {
            // El candado de sesión también se libera al finalizar la conexión PDO.
        }
    }

    public function currentDatabaseName(): string
    {
        try {
            switch ($this->driver) {
                case 'mysql':
                    return (string)$this->pdo->query('SELECT DATABASE()')->fetchColumn();
                case 'pgsql':
                    return (string)$this->pdo->query('SELECT current_database()')->fetchColumn();
                case 'sqlsrv':
                    return (string)$this->pdo->query('SELECT DB_NAME()')->fetchColumn();
                default:
                    return 'sqlite';
            }
        } catch (\Throwable $e) {
            return 'default';
        }
    }
}
