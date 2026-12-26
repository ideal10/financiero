<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\ReciboCaja\ReciboCajaSearch;
use PHPUnit\Framework\TestCase;

final class ReciboCajaSearchTest extends TestCase
{
    public function test_it_reads_the_filters_and_drops_the_bad_ones(): void
    {
        $search = ReciboCajaSearch::fromInput(['liquidacion' => ' 31 ', 'tipo' => '3', 'cuenta' => '111005', 'valor' => '1,000.50', 'estado' => 'N', 'fecha_inicial' => '2026-01-01', 'pagina' => '2', 'por_pagina' => '50']);

        $this->assertSame([31, '3', '111005', '1000.50', 'N', '2026-01-01', 2, 50], [$search->settlement, $search->type, $search->account, $search->value, $search->status, $search->dateFrom, $search->page, $search->perPage]);
        $bad = ReciboCajaSearch::fromInput(['numero' => 'x', 'tipo' => '7', 'estado' => 'Z', 'fecha_inicial' => '01/01/2026']);
        $this->assertSame([null, '', '', ''], [$bad->number, $bad->type, $bad->status, $bad->dateFrom]);
    }

    public function test_the_number_the_text_and_the_settlement_search_in_every_date(): void
    {
        $this->assertTrue((new ReciboCajaSearch(type: '1'))->isDateRangeApplied());
        $this->assertFalse((new ReciboCajaSearch(number: 1))->isDateRangeApplied());
        $this->assertFalse((new ReciboCajaSearch(text: 'ana'))->isDateRangeApplied());
        $this->assertFalse((new ReciboCajaSearch(settlement: 31))->isDateRangeApplied());
    }

    public function test_all_pages_keeps_every_filter(): void
    {
        $search = new ReciboCajaSearch('ana', 'S', '2026-01-01', '2026-01-31', 3, 25, 9, '10', 31, '111005', '2');

        $this->assertEquals(new ReciboCajaSearch('ana', 'S', '2026-01-01', '2026-01-31', 1, null, 9, '10', 31, '111005', '2'), $search->allPages());
    }

    public function test_the_label_names_only_what_filtered(): void
    {
        $this->assertSame('Recibo: 12', (new ReciboCajaSearch(text: 'ana', number: 12))->label());
        $this->assertSame('Sin filtros', (new ReciboCajaSearch())->label());
        $this->assertSame('Buscar: ana   ·   Tipo: Predial   ·   Estado: Activo', (new ReciboCajaSearch(text: 'ana', status: 'S', dateFrom: '2026-01-01', type: '1'))->label());
    }
}
