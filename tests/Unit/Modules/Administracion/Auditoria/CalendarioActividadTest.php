<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\CalendarioActividad;
use PHPUnit\Framework\TestCase;

final class CalendarioActividadTest extends TestCase
{
    public function test_each_day_has_its_total_and_its_actions(): void
    {
        $this->assertSame([
            '2026-12-27' => ['total' => 1, 'acciones' => ['Anular' => 1]],
            '2026-12-28' => ['total' => 5, 'acciones' => ['Crear' => 3, 'Sin clasificar' => 2]],
        ], CalendarioActividad::of([
            ['dia' => '2026-12-27', 'accion' => 'anular', 'total' => 1],
            ['dia' => '2026-12-28', 'accion' => 'crear', 'total' => 3],
            ['dia' => '2026-12-28', 'accion' => '', 'total' => 2],
        ]));
        $this->assertSame([], CalendarioActividad::of([]));
    }

    public function test_the_weeks_start_on_monday_and_leave_out_the_dates_out_of_range(): void
    {
        $this->assertSame([
            [null, null, '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02', '2027-01-03'],
            ['2027-01-04', null, null, null, null, null, null],
        ], CalendarioActividad::weeks('2026-12-30', '2027-01-04'));
    }

    public function test_a_strip_names_each_month_and_year_once(): void
    {
        $strips = CalendarioActividad::strips('2024-12-28', '2026-01-10');

        $this->assertSame([53, 2], array_map(count(...), $strips));
        // La última semana de 2024: su año no cabe antes del de 2025.
        $this->assertSame([['', 'Dic'], ['2025', 'Ene'], ['', '']], array_map(static fn (array $week): array => [$week['anio'], $week['mes']], array_slice($strips[0], 0, 3)));
        $this->assertSame(['2026', 'Ene'], [$strips[1][0]['anio'], $strips[1][0]['mes']]);
    }
}
