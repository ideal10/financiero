<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComisionSearch;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionSearchTest extends TestCase
{
    public function test_it_reads_the_filters_and_the_page(): void
    {
        $search = DevolucionComisionSearch::fromInput(['texto' => ' 900 ', 'fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'pagina' => '3', 'por_pagina' => '100', 'estado' => 'N']);

        $this->assertSame(['900', '2026-03-01', '2026-03-31', 3, 100, 'N'], [$search->text, $search->dateFrom, $search->dateTo, $search->page, $search->perPage, $search->status]);
    }

    public function test_an_empty_page_size_lists_everything_and_an_unknown_one_falls_back(): void
    {
        $this->assertNull(DevolucionComisionSearch::fromInput(['por_pagina' => ''])->perPage);
        $this->assertSame(25, DevolucionComisionSearch::fromInput(['por_pagina' => '5000'])->perPage);
        $this->assertSame(1, DevolucionComisionSearch::fromInput(['pagina' => '-2'])->page);
    }

    public function test_a_bad_date_or_status_is_dropped(): void
    {
        $this->assertSame('', DevolucionComisionSearch::fromInput(['fecha_final' => "2026-03-01' OR 1"])->dateTo);
        $this->assertSame('', DevolucionComisionSearch::fromInput(['estado' => 'X'])->status);
        $this->assertSame('', DevolucionComisionSearch::fromInput(['texto' => ['a']])->text);
    }

}
