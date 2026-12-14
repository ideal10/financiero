<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\GeneralPublicationCache;
use App\Home\Publications\Importance;
use App\Home\Publications\Publication;
use App\Home\Publications\PublicationSource;
use App\Ideal10\Ideal10ApiUnavailable;
use PHPUnit\Framework\TestCase;

final class GeneralPublicationCacheTest extends TestCase
{
    public function test_they_are_read_once_and_kept_for_five_minutes(): void
    {
        $session = [];
        $calls = 0;
        $load = function () use (&$calls): array {
            $calls++;

            return [new Publication(PublicationSource::General, 4, 'Cierre', '2026-12-15', '2026-12-31', Importance::Urgent, 'https://ideal-10.com/c.jpg', '<p>x</p>', null)];
        };

        $first = GeneralPublicationCache::publications($session, $load, 1000);
        $cached = GeneralPublicationCache::publications($session, $load, 1299);

        $this->assertSame(1, $calls);
        $this->assertEquals($first, $cached);
        $this->assertSame(Importance::Urgent, $cached[0]->importance);

        GeneralPublicationCache::publications($session, $load, 1300);
        $this->assertSame(2, $calls);
    }

    public function test_an_unreachable_site_gives_none_and_is_retried_after_a_minute(): void
    {
        $session = [];
        $calls = 0;
        $load = function () use (&$calls): array {
            $calls++;

            throw new Ideal10ApiUnavailable('down');
        };

        $previous = ini_set('error_log', '/dev/null');
        try {
            $this->assertSame([], GeneralPublicationCache::publications($session, $load, 1000));
            $this->assertSame([], GeneralPublicationCache::publications($session, $load, 1059));
            $this->assertSame(1, $calls);
            GeneralPublicationCache::publications($session, $load, 1060);
            $this->assertSame(2, $calls);
        } finally {
            ini_set('error_log', (string) $previous);
        }
    }
}
