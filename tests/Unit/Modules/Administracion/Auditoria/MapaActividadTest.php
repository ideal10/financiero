<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\MapaActividad;
use PHPUnit\Framework\TestCase;

final class MapaActividadTest extends TestCase
{
    public function test_it_adds_the_same_day_and_hour_of_every_week_from_monday_to_sunday(): void
    {
        $days = MapaActividad::of([
            ['dia' => '2026-12-21', 'hora' => 9, 'total' => 2], // lunes
            ['dia' => '2026-12-27', 'hora' => 23, 'total' => 1], // domingo
            ['dia' => '2026-12-28', 'hora' => 9, 'total' => 3], // lunes
            ['dia' => '2026-12-28', 'hora' => 0, 'total' => 4],
        ])->days;

        $this->assertSame([5, 4, 1], [$days[0][9], $days[0][0], $days[6][23]]);
        $this->assertSame(10, array_sum(array_merge(...$days)));
    }

    public function test_every_cell_is_there_with_zero_when_nothing_happened(): void
    {
        $this->assertSame(array_fill(0, 7, array_fill(0, 24, 0)), MapaActividad::of([])->days);
    }
}
