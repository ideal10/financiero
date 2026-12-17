<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportFilters;
use PHPUnit\Framework\TestCase;

final class IdentificacionReportFiltersTest extends TestCase
{
    public function test_it_reads_the_dates_and_the_status_of_the_request(): void
    {
        $filters = IdentificacionReportFilters::fromInput(['fecha_inicial' => '2026-03-01', 'fecha_final' => ' 2026-03-31 ', 'estado' => 'S']);

        $this->assertSame('2026-03-01', $filters->dateFrom);
        $this->assertSame('2026-03-31', $filters->dateTo);
        $this->assertSame('S', $filters->status);
    }

    public function test_missing_or_non_text_values_are_blank(): void
    {
        $filters = IdentificacionReportFilters::fromInput(['fecha_inicial' => ['2026-03-01'], 'estado' => null]);

        $this->assertSame(['', '', ''], [$filters->dateFrom, $filters->dateTo, $filters->status]);
    }

    public function test_a_date_that_is_not_a_real_day_is_dropped(): void
    {
        $filters = new IdentificacionReportFilters('01/03/2026', '2026-02-30');

        $this->assertSame(['', ''], [$filters->dateFrom, $filters->dateTo]);
        $this->assertSame('2024-02-29', (new IdentificacionReportFilters('2024-02-29'))->dateFrom);
    }
}
