<?php

declare(strict_types=1);

namespace App;

use App\Foundation\Application;
use App\Providers\DatabaseServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * The single source of database credentials and connections.
 *
 * With TENANCY_ENABLED=true (see Tenancy::isEnabled()), credentials come
 * from the request host's `tenants` row in the central registry, which DB_*
 * then points at (see CentralDatabase); the CLI has no request host, so it
 * has no tenant DB. Otherwise they come from the DB_* variables (the
 * process environment, else `.env`; see Env). When none of them is set, the
 * legacy `zxy.inc.php` is used instead: the per-domain
 * `Librerias/core/bases/zxy<code>.inc.php` for the session's
 * `codigo_dominio` when it exists, else the root one. The legacy helpers in
 * comun.inc and Librerias/core/Helpers.php delegate here. Other DBs of the
 * tenant's network (`redglobal`) are reached through configFor().
 */
final class Database
{
    public const int DEFAULT_PORT = 3306;

    private const array REQUIRED_ENV = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];

    /** @var array{host: string, port: int, database: string, username: string, password: string, source: 'tenant'|'env'|'zxy'}|null */
    private static ?array $config = null;

    /**
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'tenant'|'env'|'zxy'}
     *
     * @throws RuntimeException on the CLI with tenancy enabled, as there is no request host to pick the tenant
     */
    public static function config(): array
    {
        if (self::$config === null) {
            $tenant = null;

            if (Tenancy::isEnabled()) {
                if (Request::host() === '') {
                    throw new RuntimeException('No tenant DB on the CLI with TENANCY_ENABLED=true: it comes from the request host, and DB_* is the central DB.');
                }

                $tenant = Tenancy::current();
            }

            self::$config = self::resolve(self::envValues(), $_SESSION['codigo_dominio'] ?? null, dirname(__DIR__), $tenant);
        }

        return self::$config;
    }

    /**
     * The DB_* variables that are set.
     *
     * @return array<string, string>
     */
    public static function envValues(): array
    {
        $env = [];
        foreach ([...self::REQUIRED_ENV, 'DB_PORT'] as $key) {
            $value = env($key);
            if ($value === null || ($value === '' && $key !== 'DB_PASSWORD')) {
                continue;
            }
            $env[$key] = (string) $value;
        }

        return $env;
    }

    /**
     * Resolves the credentials from the current tenant when given, else from
     * the given DB_* values, falling back to the zxy files under $rootPath
     * when none is set.
     *
     * @param  array<string, string>  $env
     * @param  array{base: string, host: string, port: string, user: string, password: string}|null  $tenant
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'tenant'|'env'|'zxy'}
     */
    public static function resolve(array $env, ?string $domainCode, string $rootPath, ?array $tenant = null): array
    {
        if ($tenant !== null) {
            return [
                'host' => $tenant['host'],
                'port' => $tenant['port'] !== '' ? (int) $tenant['port'] : self::DEFAULT_PORT,
                'database' => $tenant['base'],
                'username' => $tenant['user'],
                'password' => $tenant['password'],
                'source' => 'tenant',
            ];
        }

        return self::fromEnv($env) ?? self::fromZxy($domainCode, $rootPath);
    }

    /**
     * The credentials in the given DB_* values, or null when none is set.
     *
     * @param  array<string, string>  $env
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'env'}|null
     *
     * @throws RuntimeException when only some of them are set
     */
    public static function fromEnv(array $env): ?array
    {
        // DB_PASSWORD may be empty (a local root account), so it only has to
        // be present; the other keys must also be non-empty.
        $missing = array_values(array_filter(
            self::REQUIRED_ENV,
            fn (string $key): bool => $key === 'DB_PASSWORD' ? ! isset($env[$key]) : ($env[$key] ?? '') === '',
        ));

        // docker compose always exports DB_PASSWORD, even blank, so it alone
        // does not make a partial config.
        if (count($missing) === count(self::REQUIRED_ENV) - 1 && ! in_array('DB_PASSWORD', $missing, true)) {
            return null;
        }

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

        return null;
    }

    /**
     * The credentials for $database (default: the current one), as
     * conectar_Multi(), connectBase() and Conexion request them for a
     * `redglobal` network member. See forDatabase().
     *
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'tenant'|'env'|'zxy'|'network'}
     */
    public static function configFor(?string $database = null, ?string $username = null): array
    {
        $config = self::config();
        $isOtherTenantDatabase = $config['source'] === 'tenant' && $database !== null && $database !== $config['database'];

        return self::forDatabase($config, $database, $username, $isOtherTenantDatabase ? TenantNetwork::credentialsFor($database) : null);
    }

    /**
     * With the tenant registry, another DB is only reachable as a member of
     * the tenant's network, with that member's own credentials ($member), so
     * a request can never reach an arbitrary DB with its own password.
     * Otherwise (and for the tenant's own DB) the current host and password
     * are reused with $database and $username swapped in, as `redglobal`
     * always assumed.
     *
     * @param  array{host: string, port: int, database: string, username: string, password: string, source: 'tenant'|'env'|'zxy'}  $config
     * @param  array{host: string, port: int, database: string, username: string, password: string, source: 'network'}|null  $member
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'tenant'|'env'|'zxy'|'network'}
     */
    public static function forDatabase(array $config, ?string $database, ?string $username, ?array $member): array
    {
        if ($member !== null) {
            return $member;
        }

        if ($database === null || $database === $config['database']) {
            return $config['source'] === 'tenant' ? $config : [...$config, 'username' => $username ?? $config['username']];
        }

        if ($config['source'] === 'tenant') {
            throw new RuntimeException("The database {$database} is not in this tenant's network.");
        }

        return [...$config, 'database' => $database, 'username' => $username ?? $config['username']];
    }

    /**
     * Opens a connection, optionally to a network member's database (see
     * configFor()). It is persistent unless $persistent is false, as for the
     * extra connections a request opens to run queries side by side (see
     * ParallelSelect), which should not stay open in every worker.
     *
     * @throws RuntimeException when the connection fails, whatever the mysqli_report() mode
     */
    public static function mysqli(?string $database = null, ?string $username = null, bool $persistent = true): mysqli
    {
        $config = self::configFor($database, $username);

        try {
            $connection = mysqli_connect(
                ($persistent ? 'p:' : '').$config['host'],
                $config['username'],
                $config['password'],
                $config['database'],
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
     * The request's tenant connection of illuminate/database (`tenant`, see
     * DatabaseServiceProvider), for `modules/` classes called from legacy
     * pages. A page reached through index.php has the application already;
     * a root screen or an AJAX script does not, so one is created with only
     * the database provider. The connection opens on its first query.
     */
    public static function connection(): Connection
    {
        $container = Container::getInstance();
        if (! $container->bound('db')) {
            $container = new Application(dirname(__DIR__));
            $container->register(DatabaseServiceProvider::class);
            $container->boot();
        }

        return $container->make('db')->connection('tenant');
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
