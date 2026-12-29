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
            'numero' => ' 12 ',
            'rp' => '45',
            'texto' => 'compra   de  insumos',
            'valor' => '1,500.50',
            'fecha_inicial' => '2026-01-01',
            'fecha_final' => '2026-12-12',
            'estado' => 'S',
            'pagina' => '3',
            'por_pagina' => '50',
        ]);

        $this->assertEquals(new DestinoCompraSearch(12, 45, 'compra de insumos', '1500.50', '2026-01-01', '2026-12-12', 'S', 3, 50), $search);
    }

    public function test_an_empty_page_size_lists_every_filing(): void
    {
        $this->assertNull(DestinoCompraSearch::fromInput(['por_pagina' => ''])->perPage);
        $this->assertSame(1, DestinoCompraSearch::fromInput(['pagina' => '-4'])->page);
    }

    public function test_what_is_not_valid_does_not_filter(): void
    {
        $search = DestinoCompraSearch::fromInput(['numero' => '1%', 'rp' => ['1'], 'texto' => null, 'estado' => 'X', 'fecha_inicial' => 'ayer', 'por_pagina' => '']);

        $this->assertEquals(new DestinoCompraSearch(perPage: null), $search);
        $this->assertSame(['sql' => '', 'parameters' => []], $search->conditionsWithStatus());
    }

    public function test_the_number_ignores_the_other_filters(): void
    {
        $search = new DestinoCompraSearch(number: 5, budgetCommitment: 7, text: 'papel', dateFrom: '2026-01-01', status: 'N');

        $this->assertSame(['sql' => ' AND dc.id = ?', 'parameters' => [5]], $search->conditionsWithStatus());
    }

    public function test_the_text_and_the_rp_ignore_the_dates(): void
    {
        $this->assertSame([7], (new DestinoCompraSearch(budgetCommitment: 7, dateFrom: '2026-01-01', dateTo: '2026-12-12'))->conditions()['parameters']);
        $this->assertSame(array_fill(0, 5, '%ana%'), (new DestinoCompraSearch(text: 'ana', dateTo: '2026-12-12'))->conditions()['parameters']);
    }

    public function test_the_value_adds_to_the_dates_and_either_date_filters_on_its_own(): void
    {
        $this->assertSame(['100', '2026-03-01'], (new DestinoCompraSearch(value: '100', dateFrom: '2026-03-01'))->conditions()['parameters']);
        $this->assertSame(' AND dc.fecha <= ?', (new DestinoCompraSearch(dateTo: '2026-03-31'))->conditions()['sql']);
    }

    public function test_the_status_is_left_out_of_the_counts(): void
    {
        $search = new DestinoCompraSearch(dateFrom: '2026-03-01', status: 'N');

        $this->assertSame(['2026-03-01'], $search->conditions()['parameters']);
        $this->assertSame(['2026-03-01', 'N'], $search->conditionsWithStatus()['parameters']);
    }

    public function test_the_label_describes_the_filters_that_applied(): void
    {
        $this->assertSame('Sin filtros', (new DestinoCompraSearch())->label());
        $this->assertSame('Código: 5', (new DestinoCompraSearch(number: 5, text: 'ana', status: 'N'))->label());
        $this->assertSame('RP: 7   ·   Buscar: ana   ·   Estado: Anulado', (new DestinoCompraSearch(budgetCommitment: 7, text: 'ana', dateFrom: '2026-01-01', status: 'N'))->label());
        $this->assertSame('Valor: 1,500.50   ·   Del 01/01/2026 al 12/12/2026', (new DestinoCompraSearch(value: '1500.5', dateFrom: '2026-01-01', dateTo: '2026-12-12'))->label());
    }

    public function test_statuses_are_labelled_as_the_legacy_excel_did(): void
    {
        $this->assertSame('Activo', DestinoCompraSearch::statusLabel('S'));
        $this->assertSame('Anulado', DestinoCompraSearch::statusLabel('N'));
        $this->assertSame('Reversado', DestinoCompraSearch::statusLabel('R'));
    }
}
