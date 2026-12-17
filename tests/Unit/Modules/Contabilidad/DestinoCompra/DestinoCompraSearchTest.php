<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\DestinoCompraSearch;
use PHPUnit\Framework\TestCase;

final class DestinoCompraSearchTest extends TestCase
{
    public function test_it_reads_the_fields_the_screen_sends(): void
    {
        $search = DestinoCompraSearch::fromInput([
            'codigo' => ' 12 ',
            'rp' => '45',
            'objeto' => 'compra   de  insumos',
            'tercero' => '900123',
            'fecha_inicial' => '2026-01-01',
            'fecha_final' => '2026-12-12',
            'estado' => 'S',
            'pagina_actual' => '3',
            'limite_pagina' => '50',
        ]);

        $this->assertEquals(new DestinoCompraSearch('12', '45', 'compra de insumos', '900123', '2026-01-01', '2026-12-12', 'S', 3, 50), $search);
    }

    public function test_an_empty_page_size_lists_every_filing_and_a_missing_one_is_the_default(): void
    {
        $this->assertNull(DestinoCompraSearch::fromInput(['limite_pagina' => ''])->perPage);
        $this->assertNull(DestinoCompraSearch::fromInput(['limite_pagina' => '0'])->perPage);
        $this->assertSame(25, DestinoCompraSearch::fromInput([])->perPage);
        $this->assertSame(25, DestinoCompraSearch::fromInput(['limite_pagina' => null])->perPage);
        $this->assertSame(1, DestinoCompraSearch::fromInput(['pagina_actual' => '-4'])->page);
    }

    public function test_values_that_are_not_text_are_ignored(): void
    {
        $search = DestinoCompraSearch::fromInput(['codigo' => ['1'], 'tercero' => null]);

        $this->assertSame('', $search->code);
        $this->assertSame('', $search->thirdParty);
    }

    public function test_empty_filters_do_not_restrict(): void
    {
        $this->assertSame(['sql' => '', 'parameters' => []], (new DestinoCompraSearch())->conditions());
        $this->assertFalse((new DestinoCompraSearch())->filtersByThirdParty());
    }

    public function test_the_code_and_the_rp_are_patterns_and_the_texts_match_anywhere(): void
    {
        $conditions = (new DestinoCompraSearch(code: '1%', budgetCommitment: '7', purpose: 'papel', thirdParty: 'ana', status: 'N'))->conditions();

        $this->assertStringContainsString('dc.id LIKE ?', $conditions['sql']);
        $this->assertStringContainsString('dc.consvigencia LIKE ?', $conditions['sql']);
        $this->assertSame(['1%', '7', '%papel%', '%ana%', '%ana%', '%ana%', '%ana%', 'N'], $conditions['parameters']);
    }

    public function test_either_date_filters_on_its_own(): void
    {
        $this->assertSame(['2026-03-01'], (new DestinoCompraSearch(dateFrom: '2026-03-01'))->conditions()['parameters']);
        $this->assertSame(' AND dc.fecha <= ?', (new DestinoCompraSearch(dateTo: '2026-03-31'))->conditions()['sql']);
        $this->assertSame(['2026-03-01', '2026-03-31'], (new DestinoCompraSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'))->conditions()['parameters']);
    }

    public function test_the_label_describes_the_filters(): void
    {
        $this->assertSame('Sin filtros', (new DestinoCompraSearch())->filterLabel());
        $this->assertSame(
            'RP: 7   ·   Tercero: ana   ·   Del 01/01/2026 al 12/12/2026   ·   Estado: Anulado',
            (new DestinoCompraSearch(budgetCommitment: '7', thirdParty: 'ana', dateFrom: '2026-01-01', dateTo: '2026-12-12', status: 'N'))->filterLabel(),
        );
        $this->assertSame('Hasta el 31/03/2026', (new DestinoCompraSearch(dateTo: '2026-03-31'))->filterLabel());
    }

    public function test_the_excel_search_keeps_the_filters_on_one_page(): void
    {
        $all = (new DestinoCompraSearch(code: '5', page: 4, perPage: 50))->allRows();

        $this->assertSame('5', $all->code);
        $this->assertSame(1, $all->page);
        $this->assertNull($all->perPage);
    }

    public function test_statuses_are_labelled_as_the_legacy_excel_did(): void
    {
        $this->assertSame('Activo', DestinoCompraSearch::statusLabel('S'));
        $this->assertSame('Anulado', DestinoCompraSearch::statusLabel('N'));
        $this->assertSame('Reversado', DestinoCompraSearch::statusLabel('R'));
    }
}
