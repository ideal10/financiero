<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\CentralDatabase;
use App\CentralMigrator;
use App\Tenancy;
use App\TenantAmsTokens;
use PDO;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

/**
 * The per-tenant AMS bridge and SSO columns of the central `tenants` table
 * (Database/Central/2026_12_22_000000_…), and the tokens written to them.
 * Runs the central migrations on a throwaway database.
 */
final class TenantAmsTokensTest extends TestCase
{
    use ThrowawayDatabase;

    private const string MIGRATION = '2026_12_22_000000_add_ams_and_identity_columns_to_tenants_table.php';

    private const array COLUMNS = ['ams_token', 'ams_inbound_token', 'identity_client_id', 'identity_client_secret', 'identity_redirect_uri', 'identity_entity_id'];

    public function test_the_migration_adds_nullable_columns_and_rolls_them_back(): void
    {
        $central = $this->centralDatabase();

        foreach (self::COLUMNS as $column) {
            $this->assertSame('YES', $this->columnNullable($central, $column), $column);
        }

        $migration = require dirname(__DIR__, 2).'/Database/Central/'.self::MIGRATION;
        $migration->down($central);

        foreach (self::COLUMNS as $column) {
            $this->assertNull($this->columnNullable($central, $column), $column);
        }
        $this->assertSame('NO', $this->columnNullable($central, 'db_password'));

        $migration->up($central);

        $this->assertSame('YES', $this->columnNullable($central, 'ams_token'));
    }

    public function test_the_central_migrator_rolls_the_migration_back_with_its_batch(): void
    {
        $central = $this->centralDatabase();

        $rolledBack = (new CentralMigrator($central, dirname(__DIR__, 2).'/Database/Central'))->rollback();

        $this->assertContains(self::MIGRATION, $rolledBack);
        $this->assertSame([], $central->query("SHOW TABLES LIKE 'tenants'")->fetchAll());
    }

    public function test_a_new_tenant_has_no_tokens_of_its_own(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, '01JBCD2V8Q4R7S9T1W3X5Y7Z9A', 'demo');

        $tokens = new TenantAmsTokens($central);

        $this->assertSame('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', $tokens->idForDomain('demo'));
        $this->assertNull($tokens->idForDomain('other'));
        $this->assertSame(['ams_token' => null, 'ams_inbound_token' => null], $tokens->find('01JBCD2V8Q4R7S9T1W3X5Y7Z9A'));
    }

    public function test_saving_writes_only_the_given_tokens_of_that_tenant(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, '01JBCD2V8Q4R7S9T1W3X5Y7Z9A', 'demo');
        $this->registerTenant($central, '01JBCD2V8Q4R7S9T1W3X5Y7Z9B', 'other');
        $tokens = new TenantAmsTokens($central);

        $tokens->save('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '1|abc', 'ams_inbound_token' => 'in-1']);
        $tokens->save('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '2|def', 'identity_client_secret' => 'ignored']);

        $this->assertSame(['ams_token' => '2|def', 'ams_inbound_token' => 'in-1'], $tokens->find('01JBCD2V8Q4R7S9T1W3X5Y7Z9A'));
        $this->assertSame(['ams_token' => null, 'ams_inbound_token' => null], $tokens->find('01JBCD2V8Q4R7S9T1W3X5Y7Z9B'));
        $this->assertNull($central->query("SELECT identity_client_secret FROM tenants WHERE id = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A'")->fetchColumn());
    }

    public function test_an_unknown_tenant_is_refused(): void
    {
        $tokens = new TenantAmsTokens($this->centralDatabase());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown tenant: 01JBCD2V8Q4R7S9T1W3X5Y7Z9A');

        $tokens->save('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '1|abc']);
    }

    public function test_a_new_inbound_token_is_64_hex_characters(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', TenantAmsTokens::newInboundToken());
        $this->assertNotSame(TenantAmsTokens::newInboundToken(), TenantAmsTokens::newInboundToken());
    }

    #[RunInSeparateProcess]
    public function test_the_resolved_tenant_carries_its_settings(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, '01JBCD2V8Q4R7S9T1W3X5Y7Z9A', 'demo');
        (new TenantAmsTokens($central))->save('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '1|abc']);
        $central->exec("UPDATE tenants SET identity_client_id = 'client-7' WHERE id = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A'");
        putenv('TENANCY_ENABLED=true');
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        (new ReflectionProperty(CentralDatabase::class, 'connection'))->setValue(null, $central);

        $this->assertSame('1|abc', Tenancy::current()['ams_token']);
        $this->assertNull(Tenancy::current()['ams_inbound_token']);
        $this->assertSame('1|abc', Tenancy::setting('ams_token'));
        $this->assertSame('client-7', Tenancy::setting('identity_client_id'));
        $this->assertNull(Tenancy::setting('identity_entity_id'));
    }

    /**
     * The throwaway database with every central migration run, through a PDO
     * configured as CentralDatabase's.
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

        return $central;
    }

    private function registerTenant(PDO $central, string $id, string $domain): void
    {
        $central->prepare("INSERT INTO tenants (id, name, domain, db_host, db_database, db_username, db_password) VALUES (?, ?, ?, 'localhost', ?, 'user', 'secret')")
            ->execute([$id, $domain, $domain, "db_{$domain}"]);
    }

    /**
     * IS_NULLABLE of a `tenants` column, or null when it does not exist.
     */
    private function columnNullable(PDO $central, string $column): ?string
    {
        $statement = $central->prepare("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tenants' AND COLUMN_NAME = ?");
        $statement->execute([$column]);
        $nullable = $statement->fetchColumn();

        return $nullable === false ? null : (string) $nullable;
    }
}
