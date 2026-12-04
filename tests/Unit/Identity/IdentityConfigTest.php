<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\IdentityConfig;
use App\Identity\IdentityMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class IdentityConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        self::unsetIdentityMode();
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
     * Clears IDENTITY_MODE from everywhere App\Env reads it.
     */
    private static function unsetIdentityMode(): void
    {
        putenv('IDENTITY_MODE');
        unset($_SERVER['IDENTITY_MODE'], $_ENV['IDENTITY_MODE']);
    }
}
