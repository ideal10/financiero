<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use PHPUnit\Framework\TestCase;

final class BusquedaCdpFiltersTest extends TestCase
{
    public function test_it_reads_the_search_form(): void
    {
        $filters = BusquedaCdpFilters::fromInput([
            'text' => '  gobierno ', 'number' => '1.204', 'date_from' => '2026-01-01', 'date_to' => '2026-12-31',
            'status' => 'C', 'per_page' => '50', 'page' => '3',
        ]);

        $this->assertEquals(new BusquedaCdpFilters('gobierno', '1204', '2026-01-01', '2026-12-31', 'C', 50, 3), $filters);
    }

    public function test_unknown_values_fall_back_to_no_filter_and_all_rows(): void
    {
        $filters = BusquedaCdpFilters::fromInput(['date_from' => '01/02/2026', 'status' => 'P', 'per_page' => '', 'page' => '0']);

        $this->assertEquals(new BusquedaCdpFilters('', '', null, null, '', null, 1), $filters);
    }
}
