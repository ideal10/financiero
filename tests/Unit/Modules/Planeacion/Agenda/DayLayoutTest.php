<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\DayLayout;
use Modules\Planeacion\Agenda\Event;
use Modules\Planeacion\Agenda\EventBlock;
use PHPUnit\Framework\TestCase;

final class DayLayoutTest extends TestCase
{
    private static function event(string $start, string $end): Event
    {
        return new Event('2026-11-17', $start, $end, '1', '1', $start, 0, 0, '00:30');
    }

    /**
     * @return list<array{string, int, int}> start time, lane and lane count of each block
     */
    private static function lanes(DayLayout $layout): array
    {
        return array_map(fn (EventBlock $block): array => [$block->event->startTime, $block->lane, $block->lanes], $layout->blocks);
    }

    public function test_an_empty_day_shows_the_default_hours(): void
    {
        $layout = DayLayout::for([]);

        $this->assertSame(DayLayout::DEFAULT_FIRST_HOUR, $layout->firstHour);
        $this->assertSame(DayLayout::DEFAULT_LAST_HOUR, $layout->lastHour);
        $this->assertSame([], $layout->blocks);
        $this->assertSame(8 * 60, $layout->firstEventStart());
    }

    public function test_the_hours_widen_to_fit_early_and_late_events(): void
    {
        $layout = DayLayout::for([self::event('04:30:00', '05:00:00'), self::event('22:00:00', '23:10:00')]);

        $this->assertSame(4, $layout->firstHour);
        $this->assertSame(24, $layout->lastHour);
        $this->assertSame(4 * 60 + 30, $layout->firstEventStart());
    }

    public function test_events_that_do_not_overlap_take_the_whole_width(): void
    {
        $layout = DayLayout::for([self::event('08:00:00', '09:00:00'), self::event('09:00:00', '10:00:00')]);

        $this->assertSame([['08:00:00', 0, 1], ['09:00:00', 0, 1]], self::lanes($layout));
    }

    public function test_overlapping_events_share_the_lanes_of_their_group(): void
    {
        $layout = DayLayout::for([
            self::event('08:00:00', '10:00:00'),
            self::event('08:30:00', '09:00:00'),
            self::event('09:00:00', '09:30:00'),
            self::event('09:15:00', '09:45:00'),
            self::event('11:00:00', '12:00:00'),
        ]);

        $this->assertSame([
            ['08:00:00', 0, 3],
            ['08:30:00', 1, 3],
            ['09:00:00', 1, 3],
            ['09:15:00', 2, 3],
            ['11:00:00', 0, 1],
        ], self::lanes($layout));
    }

    public function test_a_zero_length_event_takes_one_slot(): void
    {
        $block = DayLayout::for([self::event('08:00:00', '08:00:00')])->blocks[0];

        $this->assertSame(8 * 60, $block->start);
        $this->assertSame(8 * 60 + DayLayout::SLOT_MINUTES, $block->end);
    }

    public function test_slot_offsets_count_from_the_first_visible_hour(): void
    {
        $layout = DayLayout::for([]);

        $this->assertSame(0.0, $layout->slotOffset(6 * 60));
        $this->assertSame(10.0, $layout->slotOffset(8 * 60 + 30));
        $this->assertTrue($layout->shows(6 * 60));
        $this->assertFalse($layout->shows(22 * 60));
        $this->assertFalse($layout->shows(5 * 60 + 59));
    }
}
