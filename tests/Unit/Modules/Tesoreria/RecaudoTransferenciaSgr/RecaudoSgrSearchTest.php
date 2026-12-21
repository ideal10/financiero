<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrSearchTest extends TestCase
{
    public function test_it_reads_the_filters_with_the_default_page_size(): void
    {
        $search = RecaudoSgrSearch::fromInput(['numero' => ' 12 ', 'concepto' => 'marzo']);

        $this->assertSame(['12', 'marzo', 1, RecaudoSgrSearch::PER_PAGE], [$search->number, $search->concept, $search->page, $search->perPage]);
    }

    public function test_the_date_range_needs_both_valid_ends(): void
    {
        $search = RecaudoSgrSearch::fromInput(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-20']);
        $this->assertSame(['2026-01-01', '2026-12-20'], [$search->from, $search->to]);

        foreach ([['fecha_inicial' => '2026-01-01'], ['fecha_inicial' => '2026-02-30', 'fecha_final' => '2026-12-20']] as $input) {
            $search = RecaudoSgrSearch::fromInput($input);
            $this->assertSame(['', ''], [$search->from, $search->to]);
        }
    }

    public function test_zero_per_page_means_every_row_and_bad_pages_are_the_first(): void
    {
        $search = RecaudoSgrSearch::fromInput(['por_pagina' => '0', 'pagina' => '-3', 'numero' => ['x']]);

        $this->assertNull($search->perPage);
        $this->assertSame(1, $search->page);
        $this->assertSame('', $search->number);
    }
}
