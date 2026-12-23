<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSearch;
use PHPUnit\Framework\TestCase;

final class IdentificacionSearchTest extends TestCase
{
    public function test_it_reads_the_filters_and_the_page(): void
    {
        $search = IdentificacionSearch::fromInput(['texto' => ' marzo ', 'estado' => 'R', 'fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'pagina' => '3', 'por_pagina' => '100']);

        $this->assertSame(['marzo', 'R', '2026-03-01', '2026-03-31', 3, 100], [$search->text, $search->status, $search->dateFrom, $search->dateTo, $search->page, $search->perPage]);
    }

    public function test_an_empty_page_size_lists_everything_and_an_unknown_one_falls_back(): void
    {
        $this->assertNull(IdentificacionSearch::fromInput(['por_pagina' => ''])->perPage);
        $this->assertSame(25, IdentificacionSearch::fromInput(['por_pagina' => '5000'])->perPage);
        $this->assertSame(1, IdentificacionSearch::fromInput(['pagina' => '-2'])->page);
    }

    public function test_a_bad_date_or_status_is_dropped(): void
    {
        $this->assertSame('', IdentificacionSearch::fromInput(['fecha_final' => "2026-03-01' OR 1"])->dateTo);
        $this->assertSame('', IdentificacionSearch::fromInput(['estado' => 'X'])->status);
    }
}
