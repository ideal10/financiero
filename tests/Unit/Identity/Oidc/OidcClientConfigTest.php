<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\OidcClientConfig;
use App\Tenancy;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

/**
 * The cases with tenancy on run in their own process: they set the
 * process environment and the resolved tenant.
 */
final class OidcClientConfigTest extends TestCase
{
    private const array NAMES = ['IDENTITY_ISSUER', 'IDENTITY_CLIENT_ID', 'IDENTITY_CLIENT_SECRET', 'IDENTITY_REDIRECT_URI', 'IDENTITY_ENTITY_ID'];

    protected function tearDown(): void
    {
        foreach (self::NAMES as $name) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
    }

    public function test_it_reads_the_registration_from_the_environment(): void
    {
        $values = ['https://accounts.test/', 'client', 'secret', 'https://acme.test/identity/callback', '01JENTITY00000000000000000'];
        foreach (self::NAMES as $i => $name) {
            putenv("{$name}={$values[$i]}");
        }

        $config = OidcClientConfig::fromEnv();

        $this->assertSame('https://accounts.test', $config->issuer);
        $this->assertSame('client', $config->clientId);
        $this->assertSame('01JENTITY00000000000000000', $config->entityId);
    }

    public function test_missing_settings_are_named(): void
    {
        putenv('IDENTITY_ISSUER=https://accounts.test');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IDENTITY_CLIENT_ID, IDENTITY_CLIENT_SECRET, IDENTITY_REDIRECT_URI, IDENTITY_ENTITY_ID');

        OidcClientConfig::fromEnv();
    }

    #[RunInSeparateProcess]
    public function test_tenancy_off_ignores_the_tenant_columns(): void
    {
        self::useEnvRegistration();
        putenv('TENANCY_ENABLED=false');
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        // Would be used if the registry were consulted.
        self::setCurrentTenant(['identity_client_id' => 'tenant-client', 'identity_entity_id' => '01JTENANT0000000000000000']);

        $config = OidcClientConfig::fromEnv();

        $this->assertSame('env-client', $config->clientId);
        $this->assertSame('01JENVENTITY00000000000000', $config->entityId);
    }

    #[RunInSeparateProcess]
    public function test_the_tenants_own_client_wins_with_tenancy_on(): void
    {
        self::useEnvRegistration();
        self::startTenantRequest([
            'identity_client_id' => 'tenant-client',
            'identity_client_secret' => 'tenant-secret',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JTENANT0000000000000000',
        ]);

        $config = OidcClientConfig::fromEnv();

        $this->assertSame('https://accounts.test', $config->issuer);
        $this->assertSame('tenant-client', $config->clientId);
        $this->assertSame('tenant-secret', $config->clientSecret);
        $this->assertSame('https://demo.example.com/identity/callback', $config->redirectUri);
        $this->assertSame('01JTENANT0000000000000000', $config->entityId);
    }

    #[RunInSeparateProcess]
    public function test_an_empty_tenant_column_never_takes_the_client_of_the_env(): void
    {
        self::useEnvRegistration();
        $row = ['identity_client_id' => 'tenant-client', 'identity_client_secret' => '', 'identity_redirect_uri' => null];
        self::startTenantRequest($row);

        foreach ([OidcClientConfig::fromEnv(...), static fn () => OidcClientConfig::forTenant($row)] as $config) {
            try {
                $config();
                $this->fail('The client of the environment was used.');
            } catch (RuntimeException $e) {
                $this->assertSame('IDENTITY_MODE=idp needs identity_client_secret, identity_redirect_uri, identity_entity_id.', $e->getMessage());
            }
        }
    }

    #[RunInSeparateProcess]
    public function test_the_issuer_stays_in_the_env_and_a_tenant_cannot_fill_it(): void
    {
        self::startTenantRequest([
            'identity_client_id' => 'tenant-client',
            'identity_client_secret' => 'tenant-secret',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JTENANT0000000000000000',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IDENTITY_MODE=idp needs IDENTITY_ISSUER.');

        OidcClientConfig::fromEnv();
    }

    #[RunInSeparateProcess]
    public function test_a_setting_missing_from_the_tenant_is_named(): void
    {
        putenv('IDENTITY_ISSUER=https://accounts.test');
        self::startTenantRequest(['identity_client_id' => 'tenant-client', 'identity_redirect_uri' => 'https://demo.example.com/identity/callback']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IDENTITY_MODE=idp needs identity_client_secret, identity_entity_id.');

        OidcClientConfig::fromEnv();
    }

    private static function useEnvRegistration(): void
    {
        putenv('IDENTITY_ISSUER=https://accounts.test/');
        putenv('IDENTITY_CLIENT_ID=env-client');
        putenv('IDENTITY_CLIENT_SECRET=env-secret');
        putenv('IDENTITY_REDIRECT_URI=https://env.test/identity/callback');
        putenv('IDENTITY_ENTITY_ID=01JENVENTITY00000000000000');
    }

    /**
     * Tenancy on, a request host and an already-resolved current tenant with
     * $settings (no central DB needed).
     *
     * @param  array<string, string|null>  $settings
     */
    private static function startTenantRequest(array $settings): void
    {
        putenv('TENANCY_ENABLED=true');
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        self::setCurrentTenant($settings);
    }

    /**
     * @param  array<string, string|null>  $settings
     */
    private static function setCurrentTenant(array $settings): void
    {
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, [
            'id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A',
            'legacy_domain_code' => null,
            'base' => 'demo',
            'host' => 'localhost',
            'port' => '3306',
            'user' => 'demo',
            'password' => '',
            'ams_token' => null,
            'ams_inbound_token' => null,
            'identity_client_id' => null,
            'identity_client_secret' => null,
            'identity_redirect_uri' => null,
            'identity_entity_id' => null,
            ...$settings,
        ]);
    }
}
