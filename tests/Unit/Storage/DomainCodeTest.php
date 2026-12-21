<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage\DomainCode;
use App\Tenancy;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Each case runs in its own process: they change the process environment,
 * the session and the resolved tenant.
 */
final class DomainCodeTest extends TestCase
{
    protected function setUp(): void
    {
        self::setTenancy('false');
        $_SESSION = [];
    }

    #[RunInSeparateProcess]
    public function test_the_session_code_is_used(): void
    {
        $_SESSION['codigo_dominio'] = '02';

        $this->assertSame('02', DomainCode::current());
    }

    #[RunInSeparateProcess]
    public function test_without_a_code_and_without_tenancy_there_is_none(): void
    {
        $this->assertNull(DomainCode::current());

        $_SESSION['codigo_dominio'] = '';
        $this->assertNull(DomainCode::current());
    }

    #[RunInSeparateProcess]
    public function test_the_code_cannot_leave_its_folder(): void
    {
        $_SESSION['codigo_dominio'] = '../../.env';
        $this->assertSame('env', DomainCode::current());

        $_SESSION['codigo_dominio'] = '../';
        $this->assertNull(DomainCode::current());
    }

    #[RunInSeparateProcess]
    public function test_with_tenancy_the_tenant_code_fills_in_for_the_session(): void
    {
        self::setTenancy('true');
        self::resolveTenant('07');

        $this->assertSame('07', DomainCode::current());

        $_SESSION['codigo_dominio'] = '02';
        $this->assertSame('02', DomainCode::current());
    }

    #[RunInSeparateProcess]
    public function test_a_tenant_without_a_legacy_code_has_none(): void
    {
        self::setTenancy('true');
        self::resolveTenant(null);

        $this->assertNull(DomainCode::current());
    }

    private static function setTenancy(string $value): void
    {
        putenv("TENANCY_ENABLED={$value}");
        $_ENV['TENANCY_ENABLED'] = $_SERVER['TENANCY_ENABLED'] = $value;
    }

    /** Sets the current tenant without the central DB. */
    private static function resolveTenant(?string $legacyDomainCode): void
    {
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, [
            'id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A',
            'legacy_domain_code' => $legacyDomainCode,
            'base' => 'demo',
            'host' => 'localhost',
            'port' => '3306',
            'user' => 'demo',
            'password' => '',
        ]);
    }
}
