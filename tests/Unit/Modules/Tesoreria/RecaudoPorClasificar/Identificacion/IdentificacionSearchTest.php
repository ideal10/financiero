<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSearch;
use PHPUnit\Framework\TestCase;

final class IdentificacionSearchTest extends TestCase
{
    public function test_it_reads_the_filters_as_typed(): void
    {
        $search = IdentificacionSearch::fromInput(['numero' => ' 5', 'concepto' => 'x ', 'fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31']);

        $this->assertSame([' 5', 'x ', '2026-03-01', '2026-03-31'], [$search->number, $search->concept, $search->dateFrom, $search->dateTo]);
    }

    public function test_without_any_filter_nothing_is_searched(): void
    {
        $this->assertFalse((new IdentificacionSearch())->hasFilter());
        $this->assertTrue((new IdentificacionSearch(concept: 'x'))->hasFilter());
    }

    public function test_the_end_date_is_today_when_it_is_blank(): void
    {
        $this->assertSame(['from' => '2026-03-01', 'to' => '2026-12-15'], (new IdentificacionSearch(dateFrom: '2026-03-01'))->period('2026-12-15'));
        $this->assertSame(['from' => '2026-03-01', 'to' => '2026-03-31'], (new IdentificacionSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'))->period('2026-12-15'));
    }

    public function test_an_end_date_alone_does_not_filter(): void
    {
        $this->assertNull((new IdentificacionSearch(dateTo: '2026-03-31'))->period('2026-12-15'));
    }
}
