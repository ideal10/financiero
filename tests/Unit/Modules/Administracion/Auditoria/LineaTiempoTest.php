<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\LineaTiempo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LineaTiempoTest extends TestCase
{
    public function test_a_short_range_goes_by_day_with_the_empty_ones_in_zero(): void
    {
        $this->assertSame([
            'agrupacion' => 'dia',
            'puntos' => [
                ['etiqueta' => '30/11/2026', 'total' => 0],
                ['etiqueta' => '01/12/2026', 'total' => 5],
                ['etiqueta' => '02/12/2026', 'total' => 0],
            ],
        ], LineaTiempo::of(['2026-12-01' => 5], '2026-11-30', '2026-12-02')->toArray());
    }

    public function test_weeks_start_on_monday_and_the_first_one_on_the_first_day_of_the_range(): void
    {
        // El 01/10/2026 es jueves.
        $line = LineaTiempo::of(['2026-10-01' => 1, '2026-10-04' => 2, '2026-10-05' => 4], '2026-10-01', '2026-11-30');

        $this->assertSame('semana', $line->groupedBy);
        $this->assertSame([['etiqueta' => '01/10/2026', 'total' => 3], ['etiqueta' => '05/10/2026', 'total' => 4]], array_slice($line->points, 0, 2));
    }

    public function test_months_are_named(): void
    {
        $line = LineaTiempo::of(['2026-01-31' => 1, '2026-12-28' => 2], '2026-01-01', '2026-12-28');

        $this->assertCount(12, $line->points);
        $this->assertSame([['etiqueta' => 'Ene 2026', 'total' => 1], ['etiqueta' => 'Dic 2026', 'total' => 2]], [$line->points[0], $line->points[11]]);
    }

    #[DataProvider('ranges')]
    public function test_the_grouping_follows_the_length_of_the_range(string $expected, string $from, string $to): void
    {
        $line = LineaTiempo::of([$from => 1], $from, $to);

        $this->assertSame($expected, $line->groupedBy);
        $this->assertSame(1, array_sum(array_column($line->points, 'total')));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function ranges(): iterable
    {
        yield 'one day' => ['dia', '2026-12-01', '2026-12-01'];
        yield '31 days' => ['dia', '2026-12-01', '2026-12-31'];
        yield '32 days' => ['semana', '2026-12-01', '2027-01-01'];
        yield 'a year' => ['mes', '2026-01-01', '2026-12-31'];
        yield 'six years' => ['anio', '2021-01-01', '2026-12-31'];
    }

    public function test_without_dates_or_with_one_that_does_not_exist_it_covers_the_records(): void
    {
        $line = LineaTiempo::of(['2026-12-01' => 1, '2026-12-03' => 1], '', '2026-12-99');

        $this->assertSame(['01/12/2026', '02/12/2026', '03/12/2026'], array_column($line->points, 'etiqueta'));
    }

    public function test_without_records_there_are_no_points(): void
    {
        $this->assertSame([], LineaTiempo::of([], '2026-01-01', '2026-12-31')->points);
    }
}
