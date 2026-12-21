<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaFilters;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaSearch;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaSearchTest extends TestCase
{
    public function test_the_filters_are_read_trimmed_and_a_bad_date_is_dropped(): void
    {
        $filters = LiquidacionTransferenciaFilters::fromInput([
            'fecha_inicial' => '2026-01-01', 'fecha_final' => '01/02/2026', 'codigo' => ' 12 ', 'documento' => '892', 'buscar' => ' aportes ',
        ]);

        $this->assertEquals(new LiquidacionTransferenciaFilters('2026-01-01', '', '12', '892', 'aportes'), $filters);
    }

    public function test_legacy_quirk_the_date_range_is_dropped_when_any_other_filter_is_set(): void
    {
        // LiquidacionesModel::selectDatos() cleared the BETWEEN when buscar, codigo or documento came.
        $this->assertTrue((new LiquidacionTransferenciaFilters('2026-01-01', '2026-12-31'))->isDateRangeApplied());
        foreach ([['text' => 'a'], ['number' => '1'], ['document' => '8']] as $other) {
            $this->assertFalse((new LiquidacionTransferenciaFilters('2026-01-01', '2026-12-31', ...$other))->isDateRangeApplied());
        }
    }

    public function test_the_label_names_the_filters_that_apply(): void
    {
        $this->assertSame('Sin filtros', (new LiquidacionTransferenciaFilters())->label());
        $this->assertSame('Del 01/01/2026 al 31/12/2026', (new LiquidacionTransferenciaFilters('2026-01-01', '2026-12-31'))->label());
        $this->assertSame('Código: 12   ·   Buscar: aportes', (new LiquidacionTransferenciaFilters('2026-01-01', '2026-12-31', '12', '', 'aportes'))->label());
    }

    public function test_it_pages_by_25_unless_told_otherwise(): void
    {
        $this->assertSame([1, 25], [LiquidacionTransferenciaSearch::fromInput([])->page, LiquidacionTransferenciaSearch::fromInput([])->perPage]);
        $this->assertSame([3, 50], [LiquidacionTransferenciaSearch::fromInput(['pagina' => '3', 'por_pagina' => '50'])->page, LiquidacionTransferenciaSearch::fromInput(['pagina' => '3', 'por_pagina' => '50'])->perPage]);
        $this->assertNull(LiquidacionTransferenciaSearch::fromInput(['por_pagina' => '0'])->perPage);
        $this->assertSame(1, LiquidacionTransferenciaSearch::fromInput(['pagina' => '-4'])->page);
        $this->assertNull(LiquidacionTransferenciaSearch::all(new LiquidacionTransferenciaFilters())->perPage);
    }
}
