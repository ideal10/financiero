<?php

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Connection to financiero's dedicated central DB (tenant registry). With
 * TENANCY_ENABLED=true the DB_* variables point here, and each request's
 * tenant DB comes from the registry instead (see App\Database).
 */
class CentralDatabase
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        self::$connection ??= self::connect();

        return self::$connection;
    }

    /**
     * The registry's credentials from DB_*. Refused without tenancy, where
     * DB_* is the tenant DB: the registry tables must never be created or
     * read there.
     *
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'env'}
     *
     * @throws RuntimeException when tenancy is disabled or DB_* is incomplete
     */
    public static function config(): array
    {
        if (! Tenancy::isEnabled()) {
            throw new RuntimeException('The central DB is only used with TENANCY_ENABLED=true; without it DB_* is the tenant DB.');
        }

        return Database::fromEnv(Database::envValues())
            ?? throw new RuntimeException('Missing central DB config: with TENANCY_ENABLED=true set DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD to the central DB (see .env.example).');
    }

    private static function connect(): PDO
    {
        $config = self::config();

        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";

        try {
            return new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Unable to connect to central database: '.$e->getMessage(), 0, $e);
        }
    }
}
