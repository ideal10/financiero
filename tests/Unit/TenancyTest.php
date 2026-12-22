<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tenancy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

/**
 * Each case runs in its own process: they change the process environment.
 */
final class TenancyTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_tenancy_is_disabled_when_unset(): void
    {
        self::unsetTenancyEnabled();

        $this->assertFalse(Tenancy::isEnabled());
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function booleans(): array
    {
        return [
            'true' => ['true', true],
            'TRUE' => ['TRUE', true],
            '1' => ['1', true],
            'on' => ['on', true],
            'false' => ['false', false],
            '0' => ['0', false],
            'off' => ['off', false],
        ];
    }

    #[DataProvider('booleans')]
    #[RunInSeparateProcess]
    public function test_tenancy_enabled_reads_a_boolean(string $value, bool $expected): void
    {
        self::unsetTenancyEnabled();
        putenv("TENANCY_ENABLED={$value}");

        $this->assertSame($expected, Tenancy::isEnabled());
    }

    #[RunInSeparateProcess]
    public function test_an_unrecognized_value_is_rejected_instead_of_read_as_disabled(): void
    {
        self::unsetTenancyEnabled();
        putenv('TENANCY_ENABLED=enabled');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('TENANCY_ENABLED must be true or false, got: enabled');

        Tenancy::isEnabled();
    }

    #[RunInSeparateProcess]
    public function test_an_unbound_session_is_bound_to_the_current_tenant(): void
    {
        self::startTenantRequest('01JBCD2V8Q4R7S9T1W3X5Y7Z9A');
        $_SESSION['idusuario'] = '7';

        Tenancy::guardSession();

        $this->assertSame(['idusuario' => '7', 'tenant_id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A'], $_SESSION);
    }

    #[RunInSeparateProcess]
    public function test_a_session_of_the_same_tenant_is_kept(): void
    {
        self::startTenantRequest('01JBCD2V8Q4R7S9T1W3X5Y7Z9A');
        $_SESSION = ['tenant_id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A', 'idusuario' => '7'];
        $id = session_id();

        Tenancy::guardSession();

        $this->assertSame('7', $_SESSION['idusuario']);
        $this->assertSame($id, session_id());
    }

    #[RunInSeparateProcess]
    public function test_a_session_from_another_tenant_is_emptied_and_renewed(): void
    {
        self::startTenantRequest('01JBCD2V8Q4R7S9T1W3X5Y7Z9A');
        $_SESSION = ['tenant_id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9B', 'idusuario' => '7', 'login' => true];
        $id = session_id();

        Tenancy::guardSession();

        $this->assertSame(['tenant_id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A'], $_SESSION);
        $this->assertNotSame($id, session_id());
    }

    #[RunInSeparateProcess]
    public function test_the_session_is_left_alone_with_tenancy_off(): void
    {
        self::unsetTenancyEnabled();
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        self::startSession();
        $_SESSION = ['tenant_id' => 'other', 'idusuario' => '7'];

        Tenancy::guardSession();

        $this->assertSame(['tenant_id' => 'other', 'idusuario' => '7'], $_SESSION);
    }

    #[RunInSeparateProcess]
    public function test_a_setting_comes_from_the_current_tenant(): void
    {
        self::startTenantRequest('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '1|tenant', 'identity_client_id' => 'client-7']);

        $this->assertSame('1|tenant', Tenancy::setting('ams_token'));
        $this->assertSame('client-7', Tenancy::setting('identity_client_id'));
    }

    #[RunInSeparateProcess]
    public function test_an_empty_or_null_setting_is_left_to_the_env(): void
    {
        self::startTenantRequest('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '', 'ams_inbound_token' => null]);

        $this->assertNull(Tenancy::setting('ams_token'));
        $this->assertNull(Tenancy::setting('ams_inbound_token'));
    }

    #[RunInSeparateProcess]
    public function test_settings_are_not_read_with_tenancy_off(): void
    {
        self::unsetTenancyEnabled();
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        // Would be returned if the registry were consulted.
        self::setCurrent('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '1|tenant']);

        $this->assertNull(Tenancy::setting('ams_token'));
    }

    #[RunInSeparateProcess]
    public function test_settings_are_not_read_without_a_request_host(): void
    {
        putenv('TENANCY_ENABLED=true');
        unset($_SERVER['HTTP_HOST']);
        self::setCurrent('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ['ams_token' => '1|tenant']);

        $this->assertNull(Tenancy::setting('ams_token'));
    }

    /**
     * Tenancy on, a request host, an active session, and $tenantId as the
     * already-resolved current tenant (no central DB needed).
     *
     * @param  array<string, string|null>  $settings
     */
    private static function startTenantRequest(string $tenantId, array $settings = []): void
    {
        putenv('TENANCY_ENABLED=true');
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        self::setCurrent($tenantId, $settings);
        self::startSession();
    }

    /**
     * @param  array<string, string|null>  $settings
     */
    private static function setCurrent(string $tenantId, array $settings = []): void
    {
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, [
            'id' => $tenantId,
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

    private static function startSession(): void
    {
        ini_set('session.use_cookies', '0');
        ini_set('session.cache_limiter', '');
        session_save_path(sys_get_temp_dir());
        session_start();
    }

    /**
     * Clears TENANCY_ENABLED from everywhere App\Env reads it, so a value in
     * the container or `.env` cannot leak into the case.
     */
    private static function unsetTenancyEnabled(): void
    {
        putenv('TENANCY_ENABLED');
        unset($_SERVER['TENANCY_ENABLED'], $_ENV['TENANCY_ENABLED']);
    }
}
