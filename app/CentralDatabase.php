<?php

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Connection to financiero's dedicated central DB (tenant registry). Reads
 * CENTRAL_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD through env(); the plain
 * DB_* variables are the tenant connection (App\Database).
 */
class CentralDatabase
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        self::$connection ??= self::connect();

        return self::$connection;
    }

    private static function connect(): PDO
    {
        $host = self::requiredEnv('CENTRAL_DB_HOST');
        $port = self::requiredEnv('CENTRAL_DB_PORT');
        $database = self::requiredEnv('CENTRAL_DB_DATABASE');
        $username = self::requiredEnv('CENTRAL_DB_USERNAME');
        $password = self::requiredEnv('CENTRAL_DB_PASSWORD');

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        try {
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Unable to connect to central database: '.$e->getMessage(), 0, $e);
        }
    }

    private static function requiredEnv(string $key): string
    {
        return env($key) ?? throw new RuntimeException("Missing required central DB config: {$key}. Set it in .env (see .env.example).");
    }
}
