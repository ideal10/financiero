<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use PHPUnit\Framework\TestCase;

final class ReversionSearchTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $search = ReversionSearch::fromInput(['numero' => '12', 'texto' => ' ana ', 'valor' => '1,000.50', 'vigencia' => '2025', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31', 'pagina' => '3', 'por_pagina' => '50']);

        $this->assertEquals(new ReversionSearch('ana', '2026-01-01', '2026-12-31', 3, 50, 12, '1000.50', 2025), $search);
    }

    public function test_odd_input_falls_back_to_the_defaults(): void
    {
        $this->assertEquals(new ReversionSearch(), ReversionSearch::fromInput(['numero' => '1a', 'texto' => ['x'], 'valor' => '-', 'vigencia' => "2025'", 'fecha_inicial' => '01/01/2026', 'pagina' => '-1', 'por_pagina' => '0']));
    }

    public function test_the_text_and_the_number_ignore_the_dates(): void
    {
        $this->assertTrue((new ReversionSearch(value: '5'))->isDateRangeApplied());
        $this->assertFalse((new ReversionSearch('ana'))->isDateRangeApplied());
        $this->assertFalse((new ReversionSearch(number: 7))->isDateRangeApplied());
    }

    public function test_an_empty_page_size_lists_everything_on_one_page(): void
    {
        $this->assertSame(1, ReversionSearch::fromInput(['por_pagina' => ''])->pages(900));
        $this->assertSame([1, 1, 2], array_map((new ReversionSearch(perPage: 25))->pages(...), [0, 25, 26]));
    }

    public function test_the_label_names_only_what_was_applied(): void
    {
        $this->assertSame('Sin filtros', (new ReversionSearch())->label());
        $this->assertSame('Liquidación: 7', (new ReversionSearch('ana', '2026-01-01', number: 7))->label());
        $this->assertSame('Buscar: ana   ·   Valor: 1,000.50   ·   Vigencia de la liquidación: 2025', (new ReversionSearch('ana', '2026-01-01', value: '1000.5', fiscalYear: 2025))->label());
        $this->assertSame('Desde 01/01/2026', (new ReversionSearch(dateFrom: '2026-01-01'))->label());
    }
}
