<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\RecaudoSearch;
use PHPUnit\Framework\TestCase;

final class RecaudoSearchTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $search = RecaudoSearch::fromInput(['texto' => ' marzo ', 'valor' => '1,500.5', 'estado' => 'I', 'identificacion' => '4', 'cuenta' => '123-45', 'fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'pagina' => '2', 'por_pagina' => '50']);

        $this->assertSame(
            ['marzo', '1500.5', 'I', 4, '123-45', '2026-03-01', '2026-03-31', 2, 50, null],
            [$search->text, $search->value, $search->status, $search->identification, $search->account, $search->dateFrom, $search->dateTo, $search->page, $search->perPage, $search->number],
        );
    }

    public function test_what_is_not_valid_is_left_out(): void
    {
        $search = RecaudoSearch::fromInput(['numero' => 'x', 'estado' => 'Z', 'fecha_inicial' => '01/03/2026', 'por_pagina' => '']);

        $this->assertSame([null, '', '', null], [$search->number, $search->status, $search->dateFrom, $search->perPage]);
    }

    public function test_the_text_the_number_and_the_identification_ignore_the_dates(): void
    {
        $this->assertTrue((new RecaudoSearch(value: '10', account: '1'))->isDateRangeApplied());
        $this->assertFalse((new RecaudoSearch(text: 'x'))->isDateRangeApplied());
        $this->assertFalse((new RecaudoSearch(number: 1))->isDateRangeApplied());
        $this->assertFalse((new RecaudoSearch(identification: 1))->isDateRangeApplied());
    }

    public function test_the_filters_are_said_in_words(): void
    {
        $this->assertSame('Recaudo: 12', (new RecaudoSearch(text: 'x', number: 12))->label());
        $this->assertSame('Cuenta bancaria: 123-45   ·   Valor: 10.00   ·   Estado: Pendiente de identificar   ·   Desde 01/03/2026', (new RecaudoSearch(dateFrom: '2026-03-01', status: 'S', value: '10', account: '123-45'))->label());
        // Las fechas que no se aplicaron no se dicen.
        $this->assertSame('Buscar: NUBE   ·   Ingreso identificado: 4', (new RecaudoSearch(text: 'NUBE', dateFrom: '2026-03-01', identification: 4))->label());
        $this->assertSame('Sin filtros', (new RecaudoSearch())->label());
    }
}
