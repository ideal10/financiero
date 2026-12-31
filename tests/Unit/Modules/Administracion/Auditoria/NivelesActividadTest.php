<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\NivelesActividad;
use PHPUnit\Framework\TestCase;

final class NivelesActividadTest extends TestCase
{
    public function test_equal_steps_go_from_zero_to_the_highest(): void
    {
        $levels = NivelesActividad::equal([0, 3, 23]);

        $this->assertSame(['Sin actividad', '1 a 5', '6 a 10', '11 a 15', '16 a 20', '21 a 23'], array_keys($levels->legend()));
        $this->assertSame([NivelesActividad::SIN_ACTIVIDAD, '#b9f3d9', '#00523a'], [$levels->color(0), $levels->color(5), $levels->color(23)]);
    }

    public function test_balanced_steps_have_as_many_days_each(): void
    {
        $this->assertSame(['Sin actividad', 1, 2, 3, 4, '5 a 1,000'], array_keys(NivelesActividad::balanced([1000, 1, 2, 3, 4])->legend()));
    }

    public function test_few_different_totals_have_fewer_levels(): void
    {
        $this->assertSame(['Sin actividad', 1, 2], array_keys(NivelesActividad::equal([0, 1, 2])->legend()));
        $this->assertSame(['Sin actividad', '1 a 7'], array_keys(NivelesActividad::balanced([7, 7])->legend()));
    }
}
