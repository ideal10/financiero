<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TrazabilidadAlmacen;

use Modules\Contabilidad\TrazabilidadAlmacen\TraceFormat;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseTraceabilityCriteria;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseTraceabilityReport;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class WarehouseTraceabilityCriteriaTest extends TestCase
{
    public function test_the_fiscal_year_is_the_first_days(): void
    {
        $this->assertSame('2025', (new WarehouseTraceabilityCriteria('2025-12-01', '2026-01-31'))->fiscalYear());
    }

    public function test_a_date_that_is_not_y_m_d_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new WarehouseTraceabilityCriteria('01/03/2026', '2026-03-31');
    }

    public function test_numbers_read_as_whole_floats_print_without_decimals(): void
    {
        $this->assertSame(['1234', '12.5', '7', ''], [TraceFormat::number(1234.0), TraceFormat::number(12.5), TraceFormat::number(7), TraceFormat::number(null)]);
    }

    public function test_each_report_has_its_own_route_and_file(): void
    {
        $this->assertSame(
            [['radicados', 'trazabilidad-radicados', 'trazabilidad-radicados-stock-almacen.xlsx'], ['entradas', 'trazabilidad-entradas-almacen', 'trazabilidad-entradas-almacen.xlsx']],
            array_map(fn (WarehouseTraceabilityReport $report): array => [$report->value, $report->routeSegment(), $report->fileName()], WarehouseTraceabilityReport::cases()),
        );
    }
}
