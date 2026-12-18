<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\UserMenu;
use PHPUnit\Framework\TestCase;

final class UserMenuTest extends TestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('America/Bogota');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    public function test_the_session_start_shows_the_date_and_a_twelve_hour_time_with_its_period(): void
    {
        $this->assertSame('18/12/2026 · 4:39 p. m.', UserMenu::sessionStarted(strtotime('2026-12-18 16:39:02')));
        $this->assertSame('18/12/2026 · 9:05 a. m.', UserMenu::sessionStarted(strtotime('2026-12-18 09:05:00')));
    }

    public function test_noon_and_midnight_keep_their_period(): void
    {
        $this->assertSame('18/12/2026 · 12:00 p. m.', UserMenu::sessionStarted(strtotime('2026-12-18 12:00:00')));
        $this->assertSame('18/12/2026 · 12:30 a. m.', UserMenu::sessionStarted(strtotime('2026-12-18 00:30:00')));
    }

    public function test_a_session_started_before_the_login_kept_it_shows_nothing(): void
    {
        $this->assertNull(UserMenu::sessionStarted(null));
        $this->assertNull(UserMenu::sessionStarted('1734567890'));
        $this->assertNull(UserMenu::sessionStarted(0));
    }
}
