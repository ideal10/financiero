<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tenancy;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * The AMS bridge tokens of ams/Helpers.php: the current tenant's when
 * tenancy is on and its column is set, AMS_TOKEN / AMS_INBOUND_TOKEN
 * otherwise. Each case runs in its own process: they change the process
 * environment and the resolved tenant. A rejected inbound token echoes an
 * error and exits, so only accepted ones (no output) are checked here.
 */
final class AmsHelpersTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_the_service_token_comes_from_the_env_with_tenancy_off(): void
    {
        self::useEnvTokens();
        $_SERVER['HTTP_HOST'] = 'demo.example.com';

        $this->assertSame('1|env', ams_service_token());
    }

    #[RunInSeparateProcess]
    public function test_the_service_token_is_the_tenants_own_with_tenancy_on(): void
    {
        self::useEnvTokens();
        self::startTenantRequest(['ams_token' => '1|tenant']);

        $this->assertSame('1|tenant', ams_service_token());
    }

    #[RunInSeparateProcess]
    public function test_the_service_token_falls_back_to_the_env_while_the_tenant_has_none(): void
    {
        self::useEnvTokens();
        self::startTenantRequest(['ams_token' => '']);

        $this->assertSame('1|env', ams_service_token());
    }

    #[RunInSeparateProcess]
    public function test_the_embed_address_has_a_port_only_when_the_browser_needs_one(): void
    {
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        foreach (['AMS_SCHEME' => 'http', 'AMS_HOST' => 'ams.test', 'AMS_PORT' => '8080', 'AMS_EMBED_PORT' => ''] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
        $this->assertSame('http://demo.ams.test', ams_embed_base_url());

        putenv('AMS_EMBED_PORT=8090');
        $_ENV['AMS_EMBED_PORT'] = $_SERVER['AMS_EMBED_PORT'] = '8090';
        $this->assertSame('http://demo.ams.test:8090', ams_embed_base_url());
    }

    #[RunInSeparateProcess]
    public function test_the_env_inbound_token_is_accepted_with_tenancy_off(): void
    {
        self::useEnvTokens();
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer inbound-env';

        $this->expectOutputString('');

        ams_require_inbound_token();
    }

    #[RunInSeparateProcess]
    public function test_the_tenants_inbound_token_is_accepted_with_tenancy_on(): void
    {
        self::useEnvTokens();
        self::startTenantRequest(['ams_inbound_token' => 'inbound-tenant']);
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer inbound-tenant';

        $this->expectOutputString('');

        ams_require_inbound_token();
    }

    #[RunInSeparateProcess]
    public function test_the_env_inbound_token_is_accepted_while_the_tenant_has_none(): void
    {
        self::useEnvTokens();
        self::startTenantRequest(['ams_inbound_token' => null]);
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer inbound-env';

        $this->expectOutputString('');

        ams_require_inbound_token();
    }

    private static function useEnvTokens(): void
    {
        putenv('AMS_TOKEN=1|env');
        putenv('AMS_INBOUND_TOKEN=inbound-env');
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
