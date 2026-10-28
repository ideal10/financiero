<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tenancy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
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
