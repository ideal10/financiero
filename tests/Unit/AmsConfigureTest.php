<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\CentralMigrator;
use App\TenantAmsTokens;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * The `ams-configure` CLI, run as a process. With TENANCY_ENABLED=true it
 * writes the tokens into the tenant's central registry row (a throwaway
 * database) and never touches `.env`; the cases with tenancy off stop
 * before writing, since that mode overwrites the checkout's `.env`.
 */
final class AmsConfigureTest extends TestCase
{
    use ThrowawayDatabase;

    private const string TENANT_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    public function test_tenancy_off_still_asks_for_the_connection_settings(): void
    {
        [$code, $output, $errors] = self::runAmsConfigure(['--token=1|abc'], ['TENANCY_ENABLED' => 'false']);

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --scheme, --host, --port', $errors);
        $this->assertStringNotContainsString('--tenant', $errors);
    }

    public function test_tenancy_on_refuses_to_run_without_a_tenant(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runAmsConfigure(['--scheme=http', '--host=localhost', '--port=80', '--token=1|abc'], $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --tenant', $errors);
        $this->assertSame(['ams_token' => null, 'ams_inbound_token' => null], (new TenantAmsTokens($central))->find(self::TENANT_ID));
    }

    public function test_tenancy_on_writes_the_tokens_into_the_tenants_row(): void
    {
        $central = $this->centralDatabase();

        [$code, $output] = self::runAmsConfigure(['--tenant=demo', '--token=1|abc'], $this->tenancyEnvironment());

        $tokens = (new TenantAmsTokens($central))->find(self::TENANT_ID);
        $this->assertSame(0, $code);
        $this->assertSame('1|abc', $tokens['ams_token']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $tokens['ams_inbound_token']);
        $this->assertStringContainsString('Saved ams_token and ams_inbound_token of tenant demo ('.self::TENANT_ID.')', $output);
        $this->assertStringContainsString("ams_inbound_token={$tokens['ams_inbound_token']}", $output);
    }

    public function test_a_rerun_keeps_the_tenants_inbound_token_unless_one_is_given(): void
    {
        $central = $this->centralDatabase();
        (new TenantAmsTokens($central))->save(self::TENANT_ID, ['ams_inbound_token' => 'kept-inbound']);

        [$code, $output] = self::runAmsConfigure(['--tenant=demo', '--token=2|def', '--scheme=http', '--host=localhost', '--port=80'], $this->tenancyEnvironment());

        $this->assertSame(0, $code);
        $this->assertSame(['ams_token' => '2|def', 'ams_inbound_token' => 'kept-inbound'], (new TenantAmsTokens($central))->find(self::TENANT_ID));
        $this->assertStringContainsString('Ignored --scheme/--host/--port', $output);

        [$code] = self::runAmsConfigure(['--tenant=demo', '--token=2|def', '--inbound-token=given-inbound'], $this->tenancyEnvironment());

        $this->assertSame(0, $code);
        $this->assertSame('given-inbound', (new TenantAmsTokens($central))->find(self::TENANT_ID)['ams_inbound_token']);
    }

    public function test_an_unknown_tenant_is_refused(): void
    {
        $this->centralDatabase();

        [$code, , $errors] = self::runAmsConfigure(['--tenant=other', '--token=1|abc'], $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertStringContainsString('No tenant with domain other.', $errors);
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
     * Runs `php ams-configure` with only $environment (plus PATH) set.
     *
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     * @return array{0: int, 1: string, 2: string} exit code, stdout, stderr
     */
    private static function runAmsConfigure(array $arguments, array $environment): array
    {
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2).'/ams-configure', ...$arguments],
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
