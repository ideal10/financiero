<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\AppVersion;
use PHPUnit\Framework\TestCase;

final class AppVersionTest extends TestCase
{
    public function test_the_deployed_version_shows_the_commit_date_and_hash(): void
    {
        $this->assertSame('Ideal 10 · versión del 18/12/2026 · 8c75d1d', AppVersion::label('2026-12-18 8c75d1d'));
        $this->assertSame('Ideal 10 · versión del 01/02/2027 · 8c75d1da6b', AppVersion::label(" 2027-02-01 8c75d1da6b\n"));
    }

    public function test_a_checkout_without_a_version_shows_nothing(): void
    {
        $this->assertNull(AppVersion::label(null));
        $this->assertNull(AppVersion::label(''));
    }

    public function test_a_malformed_version_shows_nothing(): void
    {
        $this->assertNull(AppVersion::label('staging'));
        $this->assertNull(AppVersion::label('2026-12-18'));
        $this->assertNull(AppVersion::label('2026-13-40 8c75d1d'));
        $this->assertNull(AppVersion::label('2026-12-18 <script>'));
    }

    public function test_it_reads_app_version_from_the_environment(): void
    {
        putenv('APP_VERSION=2026-12-18 8c75d1d');
        try {
            $this->assertSame('Ideal 10 · versión del 18/12/2026 · 8c75d1d', AppVersion::label());
        } finally {
            putenv('APP_VERSION');
        }
    }
}
