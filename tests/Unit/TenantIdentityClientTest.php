<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\CentralMigrator;
use App\Identity\IdentityMode;
use App\TenantAmsTokens;
use App\TenantIdentityClient;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A tenant's SSO client in the identity_* columns of the central `tenants`
 * table. Runs the central migrations on a throwaway database.
 */
final class TenantIdentityClientTest extends TestCase
{
    use ThrowawayDatabase;

    private const string DEMO = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string OTHER = '01JBCD2V8Q4R7S9T1W3X5Y7Z9B';

    private const array EMPTY = ['identity_client_id' => null, 'identity_client_secret' => null, 'identity_redirect_uri' => null, 'identity_entity_id' => null];

    public function test_a_new_tenant_has_no_client_of_its_own(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, self::DEMO, 'demo');

        $client = new TenantIdentityClient($central);

        $this->assertSame(self::DEMO, $client->idForDomain('demo'));
        $this->assertNull($client->idForDomain('other'));
        $this->assertSame(self::EMPTY, $client->find(self::DEMO));
    }

    public function test_saving_writes_only_the_given_settings_of_that_tenant(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, self::DEMO, 'demo');
        $this->registerTenant($central, self::OTHER, 'other');
        (new TenantAmsTokens($central))->save(self::DEMO, ['ams_token' => '1|abc']);
        $client = new TenantIdentityClient($central);

        $client->save(self::DEMO, [
            'identity_client_id' => 'client-1',
            'identity_client_secret' => 'secret-1',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JENTITY00000000000000000',
        ]);
        $client->save(self::DEMO, ['identity_client_id' => 'client-2', 'ams_token' => 'ignored']);

        $this->assertSame([
            'identity_client_id' => 'client-2',
            'identity_client_secret' => 'secret-1',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JENTITY00000000000000000',
        ], $client->find(self::DEMO));
        $this->assertSame(self::EMPTY, $client->find(self::OTHER));
        $this->assertSame('1|abc', (new TenantAmsTokens($central))->find(self::DEMO)['ams_token']);
    }

    public function test_an_empty_value_empties_the_column(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, self::DEMO, 'demo');
        $client = new TenantIdentityClient($central);
        $client->save(self::DEMO, ['identity_client_id' => 'client-1', 'identity_entity_id' => '01JENTITY00000000000000000']);

        $client->save(self::DEMO, ['identity_client_id' => '', 'identity_entity_id' => null]);

        $this->assertSame(self::EMPTY, $client->find(self::DEMO));
        $this->assertNull($central->query("SELECT identity_client_id FROM tenants WHERE id = '".self::DEMO."'")->fetchColumn());
    }

    public function test_an_unknown_tenant_is_refused(): void
    {
        $client = new TenantIdentityClient($this->centralDatabase());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown tenant: '.self::DEMO);

        $client->save(self::DEMO, ['identity_client_id' => 'client-1']);
    }

    public function test_the_mode_is_saved_and_cleared_for_that_tenant_only(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, self::DEMO, 'demo');
        $this->registerTenant($central, self::OTHER, 'other');
        $client = new TenantIdentityClient($central);
        $client->save(self::DEMO, ['identity_client_id' => 'client-1']);
        $this->assertNull($client->mode(self::DEMO));

        $client->saveMode(self::DEMO, IdentityMode::Idp);

        $this->assertSame(IdentityMode::Idp, $client->mode(self::DEMO));
        $this->assertNull($client->mode(self::OTHER));
        $this->assertSame('client-1', $client->find(self::DEMO)['identity_client_id']);

        $client->saveMode(self::DEMO, null);

        $this->assertNull($client->mode(self::DEMO));
    }

    public function test_the_mode_of_an_unknown_tenant_is_refused(): void
    {
        $client = new TenantIdentityClient($this->centralDatabase());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown tenant: '.self::DEMO);

        $client->saveMode(self::DEMO, IdentityMode::Idp);
    }

    public function test_before_the_migration_the_client_works_and_the_mode_says_what_to_run(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, self::DEMO, 'demo');
        (require dirname(__DIR__, 2).'/Database/Central/2027_01_01_000000_add_identity_mode_to_tenants_table.php')->down($central);
        $client = new TenantIdentityClient($central);
        $client->save(self::DEMO, ['identity_client_id' => 'client-1']);
        $this->assertSame('client-1', $client->find(self::DEMO)['identity_client_id']);

        foreach ([static fn () => $client->mode(self::DEMO), static fn () => $client->saveMode(self::DEMO, IdentityMode::Idp)] as $call) {
            try {
                $call();
                $this->fail('The missing column was not noticed.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('run `php central-migrate`', $e->getMessage());
            }
        }
    }

    public function test_only_active_tenants_are_listed(): void
    {
        $central = $this->centralDatabase();
        $this->registerTenant($central, self::OTHER, 'other');
        $this->registerTenant($central, self::DEMO, 'demo');
        $client = new TenantIdentityClient($central);
        $this->assertSame(['demo', 'other'], $client->activeDomains());

        $central->exec("UPDATE tenants SET is_active = 0 WHERE domain = 'other'");

        $this->assertSame(['demo'], $client->activeDomains());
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
}
