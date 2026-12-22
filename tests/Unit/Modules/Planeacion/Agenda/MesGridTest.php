<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Modules\Planeacion\Agenda\MesGrid;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class MesGridTest extends TestCase
{
    public function test_the_grid_covers_whole_weeks_starting_on_monday(): void
    {
        $grid = new MesGrid(new DateTimeImmutable('2026-11-17'));

        $this->assertSame('2026-11-01', $grid->firstOfMonth->format('Y-m-d'));
        $this->assertSame('2026-10-26', $grid->start->format('Y-m-d'));
        $this->assertSame('2026-12-06', $grid->end->format('Y-m-d'));
        $this->assertSame('1', $grid->start->format('N'));
        $this->assertSame('7', $grid->end->format('N'));
    }

    public function test_a_month_that_starts_on_monday_and_ends_on_sunday_has_no_padding(): void
    {
        $grid = new MesGrid(new DateTimeImmutable('2027-02-10'));

        $this->assertSame('2027-02-01', $grid->start->format('Y-m-d'));
        $this->assertSame('2027-02-28', $grid->end->format('Y-m-d'));
    }

    public function test_same_day_in_another_month_clamps_to_its_last_day(): void
    {
        $grid = new MesGrid(new DateTimeImmutable('2026-01-31'));

        $this->assertSame('2026-02-28', $grid->sameDayIn(1));
        $this->assertSame('2025-12-31', $grid->sameDayIn(-1));
        $this->assertSame('2026-11-17', (new MesGrid(new DateTimeImmutable('2026-12-17')))->sameDayIn(-1));
    }
}
