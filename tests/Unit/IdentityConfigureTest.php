<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\CentralMigrator;
use App\TenantIdentityClient;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * The `identity-configure` CLI, run as a process. With TENANCY_ENABLED=true
 * it writes the SSO client into the tenant's central registry row (a
 * throwaway database). With tenancy off it writes `.env` next to the script,
 * so those cases run a copy of the script in a temporary directory (with
 * `vendor` linked) instead of touching the checkout's `.env`.
 */
final class IdentityConfigureTest extends TestCase
{
    use ThrowawayDatabase;

    private const string TENANT_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const array CLIENT = [
        '--client-id=client-7',
        '--client-secret=s3cret-value',
        '--redirect-uri=https://demo.example.com/identity/callback',
        '--entity-id=01JENTITY00000000000000000',
    ];

    public function test_tenancy_on_writes_the_client_into_the_tenants_row(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--tenant=demo', ...self::CLIENT], $this->tenancyEnvironment());

        $this->assertSame(0, $code, $errors);
        $this->assertSame([
            'identity_client_id' => 'client-7',
            'identity_client_secret' => 's3cret-value',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JENTITY00000000000000000',
        ], (new TenantIdentityClient($central))->find(self::TENANT_ID));
        $this->assertStringContainsString('of tenant demo ('.self::TENANT_ID.') in the central registry; .env was not changed.', $output);
        $this->assertStringContainsString('identity_client_id=client-7', $output);
        $this->assertStringNotContainsString('s3cret-value', $output.$errors);
    }

    public function test_tenancy_on_refuses_to_run_without_a_tenant(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), self::CLIENT, $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --tenant', $errors);
        $this->assertNull((new TenantIdentityClient($central))->find(self::TENANT_ID)['identity_client_id']);
    }

    public function test_tenancy_on_requires_every_client_setting(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--tenant=demo', '--client-id=client-7'], $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --client-secret, --redirect-uri, --entity-id', $errors);
        $this->assertNull((new TenantIdentityClient($central))->find(self::TENANT_ID)['identity_client_id']);
    }

    public function test_an_unknown_tenant_is_refused(): void
    {
        $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--tenant=other', ...self::CLIENT], $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('No tenant with domain other.', $errors);
    }

    public function test_tenancy_off_writes_the_four_keys_to_env_keeping_the_other_lines(): void
    {
        $directory = self::scriptCopy();
        file_put_contents("{$directory}/.env", "AMS_TOKEN=1|abc\nIDENTITY_ISSUER=https://accounts.test\nIDENTITY_CLIENT_ID=old-client\n");

        try {
            [$code, $output, $errors] = self::runIdentityConfigure("{$directory}/identity-configure", self::CLIENT, ['TENANCY_ENABLED' => 'false']);
            $env = (string) file_get_contents("{$directory}/.env");
        } finally {
            self::removeScriptCopy($directory);
        }

        $this->assertSame(0, $code, $errors);
        $this->assertSame(
            "AMS_TOKEN=1|abc\nIDENTITY_ISSUER=https://accounts.test\nIDENTITY_CLIENT_ID=client-7\n"
            ."IDENTITY_CLIENT_SECRET=s3cret-value\nIDENTITY_REDIRECT_URI=https://demo.example.com/identity/callback\nIDENTITY_ENTITY_ID=01JENTITY00000000000000000\n",
            $env,
        );
        $this->assertStringContainsString('Wrote IDENTITY_CLIENT_ID, IDENTITY_CLIENT_SECRET, IDENTITY_REDIRECT_URI and IDENTITY_ENTITY_ID to', $output);
        $this->assertStringContainsString('IDENTITY_CLIENT_ID=client-7', $output);
        $this->assertStringNotContainsString('s3cret-value', $output.$errors);
    }

    public function test_tenancy_off_creates_env_when_there_is_none(): void
    {
        $directory = self::scriptCopy();

        try {
            [$code, $output] = self::runIdentityConfigure("{$directory}/identity-configure", ['--tenant=demo', ...self::CLIENT], ['TENANCY_ENABLED' => 'false']);
            $env = (string) file_get_contents("{$directory}/.env");
        } finally {
            self::removeScriptCopy($directory);
        }

        $this->assertSame(0, $code);
        $this->assertStringStartsWith("IDENTITY_CLIENT_ID=client-7\nIDENTITY_CLIENT_SECRET=s3cret-value\n", $env);
        $this->assertStringContainsString('Ignored --tenant', $output);
    }

    public function test_tenancy_off_still_asks_for_every_client_setting(): void
    {
        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--client-secret=x'], ['TENANCY_ENABLED' => 'false']);

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --client-id, --redirect-uri, --entity-id', $errors);
        $this->assertStringNotContainsString('--tenant', $errors);
    }

    private static function script(): string
    {
        return dirname(__DIR__, 2).'/identity-configure';
    }

    /**
     * A temporary directory holding a copy of the script and a `vendor` link
     * to the checkout's, so the script's `__DIR__/.env` is the temporary one.
     */
    private static function scriptCopy(): string
    {
        $directory = sys_get_temp_dir().'/identity-configure-'.bin2hex(random_bytes(4));
        mkdir($directory);
        copy(self::script(), "{$directory}/identity-configure");
        symlink(dirname(__DIR__, 2).'/vendor', "{$directory}/vendor");

        return $directory;
    }

    /**
     * Removes the three entries scriptCopy() and the script create; the
     * `vendor` link is removed, never what it points to.
     */
    private static function removeScriptCopy(string $directory): void
    {
        foreach (['.env', 'identity-configure', 'vendor'] as $entry) {
            if (is_file("{$directory}/{$entry}") || is_link("{$directory}/{$entry}")) {
                unlink("{$directory}/{$entry}");
            }
        }
        rmdir($directory);
    }

    /**
     * The throwaway database migrated as the central DB, with tenant "demo".
     */
    private function centralDatabase(): PDO
    {
        $this->throwawayDatabase();
        $central = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', getenv('PROPERTY_TAX_TEST_DB_HOST'), (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306), $this->database),
            (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
        );
        (new CentralMigrator($central, dirname(__DIR__, 2).'/Database/Central'))->migrate();
        $central->prepare("INSERT INTO tenants (id, name, domain, db_host, db_database, db_username, db_password) VALUES (?, 'Demo', 'demo', 'localhost', 'db_demo', 'user', 'secret')")
            ->execute([self::TENANT_ID]);

        return $central;
    }

    /**
     * @return array<string, string>
     */
    private function tenancyEnvironment(): array
    {
        return [
            'TENANCY_ENABLED' => 'true',
            'DB_HOST' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'DB_PORT' => (string) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'DB_DATABASE' => (string) $this->database,
            'DB_USERNAME' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'DB_PASSWORD' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ];
    }

    /**
     * Runs `php <script>` with only $environment (plus PATH) set.
     *
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     * @return array{0: int, 1: string, 2: string} exit code, stdout, stderr
     */
    private static function runIdentityConfigure(string $script, array $arguments, array $environment): array
    {
        $process = proc_open(
            [PHP_BINARY, $script, ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            ['PATH' => (string) getenv('PATH'), ...$environment],
        );
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output, $errors];
    }
}
