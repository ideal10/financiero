<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\IdentityConfig;
use App\Identity\IdentityMode;
use App\Tenancy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

final class IdentityConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        self::unsetIdentityMode();
        putenv('IDENTITY_ISSUER');
        unset($_SERVER['IDENTITY_ISSUER'], $_ENV['IDENTITY_ISSUER']);
    }

    /**
     * @return iterable<string, array{string|null, IdentityMode}>
     */
    public static function modes(): iterable
    {
        yield 'unset' => [null, IdentityMode::Legacy];
        yield 'empty' => ['', IdentityMode::Legacy];
        yield 'legacy' => ['legacy', IdentityMode::Legacy];
        yield 'idp' => ['idp', IdentityMode::Idp];
        yield 'any case and padding' => [' IdP ', IdentityMode::Idp];
    }

    #[DataProvider('modes')]
    public function test_it_parses_the_mode(?string $value, IdentityMode $expected): void
    {
        $this->assertSame($expected, IdentityConfig::parseMode($value));
    }

    public function test_an_unknown_mode_throws_instead_of_falling_back(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IDENTITY_MODE must be legacy or idp, got: oauth');

        IdentityConfig::parseMode('oauth');
    }

    public function test_it_reads_the_mode_from_the_environment(): void
    {
        self::unsetIdentityMode();
        $this->assertSame(IdentityMode::Legacy, IdentityConfig::mode());

        putenv('IDENTITY_MODE=idp');
        $this->assertSame(IdentityMode::Idp, IdentityConfig::mode());
    }

    /**
     * @return iterable<string, array{bool, string, array<string, string|null>, IdentityMode}>
     */
    public static function tenantModes(): iterable
    {
        yield 'the tenant wins' => [true, 'legacy', ['identity_mode' => 'idp'], IdentityMode::Idp];
        yield 'also to go back to passwords' => [true, 'idp', ['identity_mode' => 'legacy'], IdentityMode::Legacy];
        yield 'an empty column follows the environment' => [true, 'idp', ['identity_mode' => ''], IdentityMode::Idp];
        yield 'a registry without the column too' => [true, 'idp', [], IdentityMode::Idp];
        yield 'neither says' => [true, '', ['identity_mode' => null], IdentityMode::Legacy];
        yield 'tenancy off ignores it' => [false, 'legacy', ['identity_mode' => 'idp'], IdentityMode::Legacy];
    }

    /**
     * @param  array<string, string|null>  $tenant
     */
    #[DataProvider('tenantModes')]
    #[RunInSeparateProcess]
    public function test_each_tenant_chooses_its_mode(bool $tenancy, string $global, array $tenant, IdentityMode $expected): void
    {
        self::startRequest($tenancy, $global, $tenant);

        $this->assertSame($expected, IdentityConfig::mode());
    }

    #[RunInSeparateProcess]
    public function test_an_unknown_mode_of_the_tenant_throws(): void
    {
        self::startRequest(true, 'legacy', ['identity_mode' => 'oauth']);

        $this->expectException(RuntimeException::class);

        IdentityConfig::mode();
    }

    public function test_only_legacy_mode_accepts_password_logins(): void
    {
        self::unsetIdentityMode();
        $this->assertTrue(IdentityConfig::acceptsPasswordLogin());

        putenv('IDENTITY_MODE=legacy');
        $this->assertTrue(IdentityConfig::acceptsPasswordLogin());

        putenv('IDENTITY_MODE=idp');
        $this->assertFalse(IdentityConfig::acceptsPasswordLogin());
    }

    public function test_the_pages_of_the_account_are_on_the_issuer(): void
    {
        $this->assertNull(IdentityConfig::forgotPasswordUrl());
        $this->assertNull(IdentityConfig::accountUrl());

        putenv('IDENTITY_ISSUER=https://accounts.ideal-10.com/');
        $this->assertSame('https://accounts.ideal-10.com/password/forgot', IdentityConfig::forgotPasswordUrl());

        putenv('IDENTITY_ISSUER=https://ideal-10.com/cuentas');
        $this->assertSame('https://ideal-10.com/cuentas/password/forgot', IdentityConfig::forgotPasswordUrl());
        $this->assertSame('https://ideal-10.com/cuentas', IdentityConfig::accountUrl());
    }

    /**
     * @param  array<string, string|null>  $tenant  columns of the resolved tenant
     */
    private static function startRequest(bool $tenancy, string $global, array $tenant): void
    {
        putenv('TENANCY_ENABLED='.($tenancy ? 'true' : 'false'));
        putenv("IDENTITY_MODE={$global}");
        $_SERVER['HTTP_HOST'] = 'demo.example.com';
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, ['id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A', ...$tenant]);
    }

    /**
     * Clears IDENTITY_MODE from everywhere App\Env reads it.
     */
    private static function unsetIdentityMode(): void
    {
        putenv('IDENTITY_MODE');
        unset($_SERVER['IDENTITY_MODE'], $_ENV['IDENTITY_MODE']);
    }
}
