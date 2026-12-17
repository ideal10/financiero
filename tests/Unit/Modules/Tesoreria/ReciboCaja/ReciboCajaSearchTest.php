<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\ReciboCaja\ReciboCajaSearch;
use PHPUnit\Framework\TestCase;

final class ReciboCajaSearchTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $search = ReciboCajaSearch::fromInput(['numero' => ' 12 ', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31', 'tipo' => '3', 'pagina' => '2', 'por_pagina' => '50']);

        $this->assertSame(['12', '2026-01-01', '2026-01-31', '3', 2, 50], [$search->number, $search->dateFrom, $search->dateTo, $search->type, $search->page, $search->perPage]);
    }

    public function test_bad_values_fall_back_to_the_defaults_and_other_page_sizes_show_everything(): void
    {
        $search = ReciboCajaSearch::fromInput(['fecha_inicial' => '2026-13-01', 'tipo' => '7', 'pagina' => '-3', 'por_pagina' => '-1']);

        $this->assertSame(['', '', 1, null], [$search->dateFrom, $search->type, $search->page, $search->perPage]);
        $this->assertSame(10, ReciboCajaSearch::fromInput([])->perPage);
    }

    public function test_the_type_alone_does_not_search_as_on_the_legacy_screen(): void
    {
        $this->assertFalse(ReciboCajaSearch::fromInput(['tipo' => '1'])->isFiltered());
        $this->assertTrue(ReciboCajaSearch::fromInput(['numero' => '5'])->isFiltered());
        $this->assertTrue(ReciboCajaSearch::fromInput(['fecha_final' => '2026-01-31'])->isFiltered());
    }

    public function test_the_dates_only_filter_when_both_are_given(): void
    {
        $this->assertFalse(ReciboCajaSearch::fromInput(['fecha_inicial' => '2026-01-01'])->hasDateRange());
        $this->assertTrue(ReciboCajaSearch::fromInput(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31'])->hasDateRange());
    }

    public function test_all_rows_keeps_the_filters_on_a_single_page(): void
    {
        $search = (new ReciboCajaSearch('5', '2026-01-01', '2026-01-31', '2', 3, 20))->allRows();

        $this->assertSame(['5', '2026-01-01', '2026-01-31', '2', 1, null], [$search->number, $search->dateFrom, $search->dateTo, $search->type, $search->page, $search->perPage]);
    }
}
