<?php

declare(strict_types=1);

namespace App\Console;

use App\CentralDatabase;
use App\Database;
use App\Tenancy;
use mysqli;
use RuntimeException;

/**
 * Opens one entity's database from a command, where no request host says which
 * entity it is: by its database name, with the credentials of the tenant
 * registry (TENANCY_ENABLED=true) or, without it, those of DB_*.
 */
final class EntityDatabase
{
    /**
     * @throws RuntimeException when the registry has no such active entity
     */
    public static function open(string $database): mysqli
    {
        $config = Tenancy::isEnabled() ? self::fromRegistry($database) : Database::forDatabase(Database::config(), $database, null, null);
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = new mysqli($config['host'], $config['username'], $config['password'], $database, $config['port']);
        $connection->set_charset('utf8');

        return $connection;
    }

    /**
     * @return array{host: string, port: int, username: string, password: string}
     */
    private static function fromRegistry(string $database): array
    {
        $statement = CentralDatabase::connection()->prepare('SELECT db_host, db_port, db_username, db_password FROM tenants WHERE db_database = ? AND is_active = 1 LIMIT 1');
        $statement->execute([$database]);
        $tenant = $statement->fetch() ?: throw new RuntimeException("No active entity uses the database {$database}.");

        return ['host' => (string) $tenant['db_host'], 'port' => (int) ($tenant['db_port'] ?: Database::DEFAULT_PORT), 'username' => (string) $tenant['db_username'], 'password' => (string) $tenant['db_password']];
    }
}
