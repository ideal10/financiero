<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use PHPUnit\Framework\TestCase;

final class ReversionSearchTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $search = ReversionSearch::fromInput(['texto' => ' 12 ', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31', 'pagina' => '3', 'por_pagina' => '50']);

        $this->assertSame(['12', '2026-01-01', '2026-12-31', 3, 50], [$search->text, $search->dateFrom, $search->dateTo, $search->page, $search->perPage]);
        $this->assertTrue($search->filtersByDate());
    }

    public function test_odd_input_falls_back_to_the_defaults(): void
    {
        $search = ReversionSearch::fromInput(['texto' => ['x'], 'fecha_inicial' => '01/01/2026', 'fecha_final' => '2026-12-31', 'pagina' => '-1', 'por_pagina' => '7']);

        $this->assertSame(['', '', 1, 25], [$search->text, $search->dateFrom, $search->page, $search->perPage]);
        $this->assertFalse($search->filtersByDate());
    }

    public function test_an_empty_page_size_lists_everything_on_one_page(): void
    {
        $search = ReversionSearch::fromInput(['por_pagina' => '']);

        $this->assertNull($search->perPage);
        $this->assertSame(1, $search->pages(900));
    }

    public function test_pages_round_up_and_are_at_least_one(): void
    {
        $search = new ReversionSearch(perPage: 25);

        $this->assertSame([1, 1, 2], [$search->pages(0), $search->pages(25), $search->pages(26)]);
    }
}
