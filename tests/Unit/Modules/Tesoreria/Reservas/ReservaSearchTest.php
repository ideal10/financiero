<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\ReservaSearch;
use PHPUnit\Framework\TestCase;

final class ReservaSearchTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $search = ReservaSearch::fromInput(['numero' => ' 7 ', 'acuerdo' => '5', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31', 'pagina' => '3', 'por_pagina' => '20']);

        $this->assertEquals(new ReservaSearch('7', '5', '2026-01-01', '2026-01-31', 3, 20), $search);
        $this->assertTrue($search->filtersByDate());
    }

    public function test_bad_values_fall_back_and_an_empty_page_size_lists_everything(): void
    {
        $search = ReservaSearch::fromInput(['fecha_inicial' => '01/01/2026', 'pagina' => '-2', 'por_pagina' => '7']);

        $this->assertSame(['', 1, 10], [$search->dateFrom, $search->page, $search->perPage]);
        $this->assertFalse($search->filtersByDate());
        $this->assertNull(ReservaSearch::fromInput(['por_pagina' => ''])->perPage);
    }
}
