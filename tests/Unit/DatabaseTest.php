<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\CentralDatabase;
use App\Database;
use Illuminate\Container\Container;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The zxy cases run in separate processes: each fixture defines the global
 * funcion_empalme(), which cannot be redeclared within one process.
 */
final class DatabaseTest extends TestCase
{
    private const string FIXTURES = __DIR__.'/../fixtures';

    private const array ENV = [
        'DB_HOST' => 'db',
        'DB_DATABASE' => 'financiero',
        'DB_USERNAME' => 'app',
        'DB_PASSWORD' => 'secret',
    ];

    private const array TENANT = [
        'base' => 'san_juan_alcal',
        'host' => 'tenant-db',
        'port' => '3308',
        'user' => 'tenant',
        'password' => 'tenant_secret',
    ];

    public function test_tenant_config_wins_over_env_config(): void
    {
        $config = Database::resolve(self::ENV, null, self::FIXTURES.'/zxy', self::TENANT);

        $this->assertSame([
            'host' => 'tenant-db',
            'port' => 3308,
            'database' => 'san_juan_alcal',
            'username' => 'tenant',
            'password' => 'tenant_secret',
            'source' => 'tenant',
        ], $config);
    }

    public function test_tenant_config_defaults_an_empty_port(): void
    {
        $config = Database::resolve([], null, self::FIXTURES.'/missing', [...self::TENANT, 'port' => '']);

        $this->assertSame(3306, $config['port']);
        $this->assertSame('tenant', $config['source']);
    }

    #[RunInSeparateProcess]
    public function test_without_tenancy_a_web_request_connects_to_the_env_database(): void
    {
        self::putenv([...self::ENV, 'TENANCY_ENABLED' => 'false']);
        $_SERVER['HTTP_HOST'] = 'alcaldiarosa.example.com';

        $this->assertSame('env', Database::config()['source']);
        $this->assertSame('financiero', Database::config()['database']);
    }

    #[RunInSeparateProcess]
    public function test_with_tenancy_the_cli_has_no_tenant_database(): void
    {
        self::putenv([...self::ENV, 'TENANCY_ENABLED' => 'true']);
        unset($_SERVER['HTTP_HOST']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No tenant DB on the CLI with TENANCY_ENABLED=true');

        Database::config();
    }

    #[RunInSeparateProcess]
    public function test_with_tenancy_the_env_database_is_the_central_one(): void
    {
        self::putenv([...self::ENV, 'DB_PORT' => '3307', 'TENANCY_ENABLED' => 'true']);

        $this->assertSame([
            'host' => 'db',
            'port' => 3307,
            'database' => 'financiero',
            'username' => 'app',
            'password' => 'secret',
            'source' => 'env',
        ], CentralDatabase::config());
    }

    #[RunInSeparateProcess]
    public function test_without_tenancy_there_is_no_central_database(): void
    {
        self::putenv([...self::ENV, 'TENANCY_ENABLED' => 'false']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The central DB is only used with TENANCY_ENABLED=true');

        CentralDatabase::config();
    }

    #[RunInSeparateProcess]
    public function test_with_tenancy_the_central_database_needs_the_env_config(): void
    {
        foreach (array_keys(self::ENV) as $key) {
            putenv($key);
            unset($_SERVER[$key], $_ENV[$key]);
        }
        self::putenv(['TENANCY_ENABLED' => 'true']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing central DB config');

        CentralDatabase::config();
    }

    public function test_env_config_defaults_the_port(): void
    {
        $config = Database::resolve(self::ENV, null, self::FIXTURES.'/zxy');

        $this->assertSame([
            'host' => 'db',
            'port' => 3306,
            'database' => 'financiero',
            'username' => 'app',
            'password' => 'secret',
            'source' => 'env',
        ], $config);
    }

    public function test_env_config_reads_an_explicit_port(): void
    {
        $config = Database::resolve([...self::ENV, 'DB_PORT' => '3307'], null, self::FIXTURES.'/zxy');

        $this->assertSame(3307, $config['port']);
    }

    public function test_env_config_wins_over_a_domain_zxy_file(): void
    {
        $config = Database::resolve(self::ENV, 'acme', self::FIXTURES.'/zxy');

        $this->assertSame('env', $config['source']);
        $this->assertSame('financiero', $config['database']);
    }

    public function test_partial_env_config_names_the_missing_keys(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('missing: DB_USERNAME, DB_PASSWORD');

        Database::resolve(['DB_HOST' => 'db', 'DB_DATABASE' => 'financiero'], null, self::FIXTURES.'/zxy');
    }

    public function test_env_config_accepts_an_empty_password(): void
    {
        $config = Database::resolve([...self::ENV, 'DB_PASSWORD' => ''], null, self::FIXTURES.'/zxy');

        $this->assertSame('env', $config['source']);
        $this->assertSame('', $config['password']);
    }

    public function test_an_empty_password_alone_is_not_a_partial_env_config(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No DB config');

        Database::resolve(['DB_PASSWORD' => ''], null, self::FIXTURES.'/missing');
    }

    public function test_an_empty_username_is_still_missing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('missing: DB_USERNAME');

        Database::resolve([...self::ENV, 'DB_USERNAME' => '', 'DB_PASSWORD' => ''], null, self::FIXTURES.'/zxy');
    }

    public function test_a_port_alone_is_not_a_partial_env_config(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No DB config');

        Database::resolve(['DB_PORT' => '3306'], null, self::FIXTURES.'/missing');
    }

    #[RunInSeparateProcess]
    public function test_falls_back_to_the_root_zxy_file(): void
    {
        $config = Database::resolve([], null, self::FIXTURES.'/zxy');

        $this->assertSame([
            'host' => 'localhost',
            'port' => 3306,
            'database' => 'root_db',
            'username' => 'root_user',
            'password' => 'root_secret',
            'source' => 'zxy',
        ], $config);
    }

    #[RunInSeparateProcess]
    public function test_falls_back_to_the_domain_zxy_file(): void
    {
        $config = Database::resolve([], 'acme', self::FIXTURES.'/zxy');

        $this->assertSame('acme_db', $config['database']);
        $this->assertSame('acme.internal', $config['host']);
    }

    #[RunInSeparateProcess]
    public function test_unknown_domain_falls_back_to_the_root_zxy_file(): void
    {
        $config = Database::resolve([], 'other', self::FIXTURES.'/zxy');

        $this->assertSame('root_db', $config['database']);
    }

    #[RunInSeparateProcess]
    public function test_domain_code_cannot_escape_the_bases_directory(): void
    {
        $config = Database::resolve([], '../../../zxy', self::FIXTURES.'/zxy');

        $this->assertSame('root_db', $config['database']);
    }

    #[RunInSeparateProcess]
    public function test_splits_a_port_out_of_the_zxy_host(): void
    {
        $config = Database::resolve([], null, self::FIXTURES.'/zxy-port');

        $this->assertSame('db', $config['host']);
        $this->assertSame(3307, $config['port']);
    }

    public function test_fails_without_env_config_or_zxy_file(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No DB config');

        Database::resolve([], null, self::FIXTURES.'/missing');
    }

    #[RunInSeparateProcess]
    public function test_legacy_credentials_append_a_non_default_port(): void
    {
        self::putenv([...self::ENV, 'DB_PORT' => '3307']);

        $this->assertSame(['financiero', 'db:3307', 'app', 'secret'], Database::legacyCredentials());
    }

    #[RunInSeparateProcess]
    public function test_legacy_credentials_omit_the_default_port(): void
    {
        self::putenv([...self::ENV, 'DB_PORT' => '3306']);

        $this->assertSame(['financiero', 'db', 'app', 'secret'], Database::legacyCredentials());
    }

    public function test_a_network_member_connects_with_its_own_credentials(): void
    {
        $tenant = Database::resolve([], null, self::FIXTURES.'/missing', self::TENANT);
        $member = ['host' => 'other-db', 'port' => 3309, 'database' => 'cubarral_regalias', 'username' => 'regalias', 'password' => 'regalias_secret', 'source' => 'network'];

        $this->assertSame($member, Database::forDatabase($tenant, 'cubarral_regalias', 'ignored', $member));
    }

    public function test_a_tenant_cannot_reach_a_database_outside_its_network(): void
    {
        $tenant = Database::resolve([], null, self::FIXTURES.'/missing', self::TENANT);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("The database other_tenant is not in this tenant's network.");

        Database::forDatabase($tenant, 'other_tenant', 'root', null);
    }

    public function test_a_tenant_reaches_its_own_database_with_its_own_credentials(): void
    {
        $tenant = Database::resolve([], null, self::FIXTURES.'/missing', self::TENANT);

        $this->assertSame($tenant, Database::forDatabase($tenant, null, 'root', null));
        $this->assertSame($tenant, Database::forDatabase($tenant, 'san_juan_alcal', 'root', null));
    }

    public function test_without_the_registry_another_database_reuses_the_host_and_password(): void
    {
        $env = Database::resolve(self::ENV, null, self::FIXTURES.'/missing');

        $this->assertSame(
            [...$env, 'database' => 'cubarral_regalias', 'username' => 'regalias'],
            Database::forDatabase($env, 'cubarral_regalias', 'regalias', null),
        );
        $this->assertSame([...$env, 'username' => 'app'], Database::forDatabase($env, null, null, null));
    }

    #[RunInSeparateProcess]
    public function test_a_legacy_page_without_the_application_gets_the_tenant_connection_unopened(): void
    {
        self::putenv([...self::ENV, 'DB_PORT' => '3307', 'TENANCY_ENABLED' => 'false']);
        Container::setInstance(null);

        $connection = Database::connection();

        $this->assertSame('tenant', $connection->getName());
        $this->assertSame('financiero', $connection->getDatabaseName());
        $this->assertSame(['db', 3307, 'app'], [$connection->getConfig('host'), $connection->getConfig('port'), $connection->getConfig('username')]);
        $this->assertSame($connection, Database::connection(), 'the same connection for the rest of the request');
        $this->assertNotInstanceOf(\PDO::class, $connection->getRawPdo(), 'nothing opened yet');
    }

    /**
     * Sets the process environment, which App\Env reads before `.env` (and
     * which beats the container's own DB_* when run inside compose).
     *
     * @param  array<string, string>  $env
     */
    private static function putenv(array $env): void
    {
        foreach ($env as $key => $value) {
            putenv("{$key}={$value}");
        }
    }
}
