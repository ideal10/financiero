<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja\Anulacion;

use Modules\Tesoreria\ReciboCaja\Anulacion\AnnulmentSearch;
use PHPUnit\Framework\TestCase;

final class AnnulmentSearchTest extends TestCase
{
    public function test_it_reads_the_filters_of_the_screen(): void
    {
        $search = AnnulmentSearch::fromInput(['numero' => ' 12 ', 'concepto' => ' Arriendo ', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31', 'pagina' => '2', 'por_pagina' => '50']);

        $this->assertSame(['12', 'Arriendo', '2026-01-01', '2026-01-31', 2, 50], [$search->number, $search->concept, $search->dateFrom, $search->dateTo, $search->page(), $search->perPage()]);
    }

    public function test_invalid_dates_and_page_sizes_are_dropped(): void
    {
        $search = AnnulmentSearch::fromInput(['fecha_inicial' => '2026-02-30', 'pagina' => '-3', 'por_pagina' => '-1']);

        $this->assertSame(['', 1, null], [$search->dateFrom, $search->page(), $search->perPage()]);
        $this->assertSame(10, AnnulmentSearch::fromInput([])->perPage());
    }

    public function test_the_number_the_concept_or_a_date_alone_searches(): void
    {
        $this->assertFalse(AnnulmentSearch::fromInput([])->isFiltered());
        $this->assertTrue(AnnulmentSearch::fromInput(['numero' => '5'])->isFiltered());
        $this->assertTrue(AnnulmentSearch::fromInput(['concepto' => 'Arriendo'])->isFiltered());
        $this->assertTrue(AnnulmentSearch::fromInput(['fecha_final' => '2026-01-31'])->isFiltered());
    }

    public function test_the_number_and_concept_match_without_wildcards_and_a_single_date_does_not_filter(): void
    {
        $this->assertSame(
            ['sql' => ' AND r.id_recibos LIKE ? AND r.descripcion LIKE ?', 'parameters' => ['5', 'Arriendo']],
            (new AnnulmentSearch('5', 'Arriendo', '2026-01-01'))->conditions(),
        );
        $this->assertSame(
            ['sql' => ' AND r.fecha BETWEEN ? AND ?', 'parameters' => ['2026-01-01', '2026-01-31']],
            (new AnnulmentSearch(dateFrom: '2026-01-01', dateTo: '2026-01-31'))->conditions(),
        );
    }

    public function test_it_describes_its_filters_for_the_excel(): void
    {
        $this->assertSame('Recibo: 5   ·   Concepto: Arriendo   ·   Del 01/01/2026 al 31/01/2026', (new AnnulmentSearch('5', 'Arriendo', '2026-01-01', '2026-01-31'))->filterLabel());
        $this->assertSame('Sin filtros', (new AnnulmentSearch(dateTo: '2026-01-31'))->filterLabel());
    }

    public function test_the_excel_takes_every_row(): void
    {
        $search = (new AnnulmentSearch('5', 'A', '2026-01-01', '2026-01-31', 3, 20))->allRows();

        $this->assertSame(['5', 'A', '2026-01-01', '2026-01-31', 1, null], [$search->number, $search->concept, $search->dateFrom, $search->dateTo, $search->page(), $search->perPage()]);
    }
}
