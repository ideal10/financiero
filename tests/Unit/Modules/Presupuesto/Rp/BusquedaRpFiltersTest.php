<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\BusquedaRpFilters;
use PHPUnit\Framework\TestCase;

final class BusquedaRpFiltersTest extends TestCase
{
    public function test_it_reads_the_form(): void
    {
        $filters = BusquedaRpFilters::fromInput([
            'text' => ' papel ', 'number' => '1.0', 'third_party' => ' juan ', 'date_from' => '2026-01-01', 'date_to' => '2026-12-31',
            'status' => 'R', 'per_page' => '50', 'page' => '3',
        ]);

        $this->assertEquals(new BusquedaRpFilters('papel', '10', 'juan', '2026-01-01', '2026-12-31', 'R', 50, 3), $filters);
    }

    public function test_bad_values_fall_back_to_no_filter(): void
    {
        $filters = BusquedaRpFilters::fromInput(['date_from' => '01/01/2026', 'status' => 'P', 'per_page' => '', 'page' => '0']);

        $this->assertEquals(new BusquedaRpFilters('', '', '', null, null, '', null, 1), $filters);
    }
}
