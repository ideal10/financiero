<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaFilters;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSearch;
use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaSearchTest extends TestCase
{
    public function test_it_reads_the_filters_the_page_and_the_size(): void
    {
        $search = RecaudoTransferenciaSearch::fromInput([
            'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-03-31', 'codigo' => ' 7 ', 'liquidacion' => '10', 'documento' => '892', 'buscar' => 'marzo', 'pagina' => '3', 'por_pagina' => '50',
        ]);

        $this->assertEquals(new RecaudoTransferenciaFilters('2026-01-01', '2026-03-31', '7', '10', '892', 'marzo'), $search->filters);
        $this->assertSame([3, 50], [$search->page, $search->perPage]);
    }

    public function test_it_is_25_a_page_by_default_and_all_with_a_zero(): void
    {
        $this->assertSame(25, RecaudoTransferenciaSearch::fromInput([])->perPage);
        $this->assertNull(RecaudoTransferenciaSearch::fromInput(['por_pagina' => '0'])->perPage);
        $this->assertNull(RecaudoTransferenciaSearch::fromInput(['por_pagina' => '-5'])->perPage);
        $this->assertSame(1, RecaudoTransferenciaSearch::fromInput(['pagina' => '0'])->page);
    }

    public function test_a_date_that_is_not_a_date_is_dropped(): void
    {
        $search = RecaudoTransferenciaSearch::fromInput(['fecha_inicial' => '01/01/2026', 'fecha_final' => '2026-03-31']);

        $this->assertSame(['', '2026-03-31'], [$search->filters->dateFrom, $search->filters->dateTo]);
    }

    public function test_all_is_every_collection_the_filters_find(): void
    {
        $search = RecaudoTransferenciaSearch::all(new RecaudoTransferenciaFilters('2026-01-01', '2026-03-31'));

        $this->assertSame([1, null], [$search->page, $search->perPage]);
    }
}
