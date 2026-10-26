<?php

declare(strict_types=1);

namespace App;

use Dotenv\Dotenv;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * The single source of database credentials and connections.
 *
 * Credentials come from the DB_* variables (the process environment or
 * `.env`). When none of them is set, the legacy `zxy.inc.php` is used
 * instead: the per-domain `Librerias/core/bases/zxy<code>.inc.php` for the
 * session's `codigo_dominio` when it exists, else the root one. The legacy
 * helpers in comun.inc and Librerias/core/Helpers.php delegate here.
 */
final class Database
{
    public const int DEFAULT_PORT = 3306;

    private const array REQUIRED_ENV = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];

    /** @var array{host: string, port: int, database: string, username: string, password: string, source: 'env'|'zxy'}|null */
    private static ?array $config = null;

    /**
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'env'|'zxy'}
     */
    public static function config(): array
    {
        if (self::$config === null) {
            $rootPath = dirname(__DIR__);
            Dotenv::createImmutable($rootPath)->safeLoad();

            $env = [];
            foreach ([...self::REQUIRED_ENV, 'DB_PORT'] as $key) {
                $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
                if (is_string($value) && $value !== '') {
                    $env[$key] = $value;
                }
            }

            self::$config = self::resolve($env, $_SESSION['codigo_dominio'] ?? null, $rootPath);
        }

        return self::$config;
    }

    /**
     * Resolves the credentials from the given DB_* values, falling back to the
     * zxy files under $rootPath when none is set.
     *
     * @param  array<string, string>  $env
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'env'|'zxy'}
     */
    public static function resolve(array $env, ?string $domainCode, string $rootPath): array
    {
        $missing = array_values(array_filter(self::REQUIRED_ENV, fn (string $key): bool => ($env[$key] ?? '') === ''));

        if ($missing === []) {
            return [
                'host' => $env['DB_HOST'],
                'port' => isset($env['DB_PORT']) && $env['DB_PORT'] !== '' ? (int) $env['DB_PORT'] : self::DEFAULT_PORT,
                'database' => $env['DB_DATABASE'],
                'username' => $env['DB_USERNAME'],
                'password' => $env['DB_PASSWORD'],
                'source' => 'env',
            ];
        }

        // A partial set is a misconfiguration: falling back to zxy would
        // silently connect to a different database.
        if (count($missing) < count(self::REQUIRED_ENV)) {
            throw new RuntimeException('Incomplete DB config, missing: '.implode(', ', $missing).'. Set all DB_* variables in .env or none of them.');
        }

        return self::fromZxy($domainCode, $rootPath);
    }

    /**
     * Opens a persistent connection, optionally to another database or as
     * another user (with the same password), as conectar_Multi() allows.
     *
     * @throws RuntimeException when the connection fails, whatever the mysqli_report() mode
     */
    public static function mysqli(?string $database = null, ?string $username = null): mysqli
    {
        $config = self::config();

        try {
            $connection = mysqli_connect(
                'p:'.$config['host'],
                $username ?? $config['username'],
                $config['password'],
                $database ?? $config['database'],
                $config['port'],
            );
        } catch (mysqli_sql_exception $e) {
            throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        if ($connection === false) {
            throw new RuntimeException((string) mysqli_connect_error(), mysqli_connect_errno());
        }

        $connection->set_charset('utf8');

        return $connection;
    }

    /**
     * The `[database, host, user, password]` array datosiniciales() returns,
     * with the port appended to the host when it is not the default.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    public static function legacyCredentials(): array
    {
        $config = self::config();
        $host = $config['port'] === self::DEFAULT_PORT ? $config['host'] : $config['host'].':'.$config['port'];

        return [$config['database'], $host, $config['username'], $config['password']];
    }

    /**
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'zxy'}
     */
    private static function fromZxy(?string $domainCode, string $rootPath): array
    {
        $file = $rootPath.'/zxy.inc.php';
        if ($domainCode !== null && preg_match('/^[\w-]+$/', $domainCode)) {
            $domainFile = $rootPath.'/Librerias/core/bases/zxy'.$domainCode.'.inc.php';
            if (is_file($domainFile)) {
                $file = $domainFile;
            }
        }

        if (! function_exists('funcion_empalme')) {
            if (! is_file($file)) {
                throw new RuntimeException('No DB config: set the DB_* variables in .env or provide zxy.inc.php.');
            }

            require_once $file;
        }

        [$database, $host, $username, $password] = array_map(base64_decode(...), funcion_empalme());

        $port = self::DEFAULT_PORT;
        if (preg_match('/^(.+):(\d+)$/', $host, $matches)) {
            [, $host, $port] = $matches;
            $port = (int) $port;
        }

        return [
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
            'source' => 'zxy',
        ];
    }
}
