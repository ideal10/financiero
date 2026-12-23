<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\IngresoSearch;
use PHPUnit\Framework\TestCase;

final class IngresoSearchTest extends TestCase
{
    public function test_it_reads_the_filters_and_ignores_an_unknown_status(): void
    {
        $search = IngresoSearch::fromInput(['texto' => ' acme ', 'liquidacion' => '8', 'cuenta' => '111005', 'valor' => '1,000.50', 'estado' => 'X', 'pagina' => '2', 'por_pagina' => '10']);

        $this->assertSame(['acme', 8, '111005', '', 2, 10], [$search->text, $search->settlement, $search->account, $search->status, $search->page, $search->perPage]);
        $this->assertSame(1000.5, (float) $search->value);
        $this->assertNull($search->allPages()->perPage);
    }

    public function test_the_dates_do_not_apply_with_a_text_a_number_or_a_settlement(): void
    {
        $dates = ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31'];

        $this->assertTrue(IngresoSearch::fromInput($dates + ['cuenta' => '1'])->isDateRangeApplied());
        foreach (['texto', 'numero', 'liquidacion'] as $filter) {
            $this->assertFalse(IngresoSearch::fromInput($dates + [$filter => '5'])->isDateRangeApplied());
        }
    }

    public function test_the_label_says_the_filters_in_words(): void
    {
        $dates = ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31'];

        $this->assertSame('Recaudo: 5', IngresoSearch::fromInput($dates + ['numero' => '5', 'texto' => 'x'])->label());
        $this->assertSame('Cuenta: 111005   ·   Valor o neto: 1,000.00   ·   Estado: Activo   ·   Del 01/01/2026 al 31/01/2026', IngresoSearch::fromInput($dates + ['cuenta' => '111005', 'valor' => '1000', 'estado' => 'S'])->label());
        $this->assertSame('Buscar: acme   ·   Liquidación: 8', IngresoSearch::fromInput($dates + ['texto' => 'acme', 'liquidacion' => '8'])->label());
        $this->assertSame('Sin filtros', (new IngresoSearch())->label());
    }
}
