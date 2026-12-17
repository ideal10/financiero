<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TrazabilidadAlmacen;

use Modules\Contabilidad\TrazabilidadAlmacen\TrazaFormat;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazabilidadAlmacenCriteria;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazabilidadAlmacenReport;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TrazabilidadAlmacenCriteriaTest extends TestCase
{
    public function test_the_fiscal_year_is_the_first_days(): void
    {
        $this->assertSame('2025', (new TrazabilidadAlmacenCriteria('2025-12-01', '2026-01-31'))->fiscalYear());
    }

    public function test_a_date_that_is_not_y_m_d_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TrazabilidadAlmacenCriteria('01/03/2026', '2026-03-31');
    }

    public function test_numbers_read_as_whole_floats_print_without_decimals(): void
    {
        $this->assertSame(['1234', '12.5', '7', ''], [TrazaFormat::number(1234.0), TrazaFormat::number(12.5), TrazaFormat::number(7), TrazaFormat::number(null)]);
    }

    public function test_each_report_has_its_own_route_and_file(): void
    {
        $this->assertSame(
            [['radicados', 'trazabilidad-radicados', 'trazabilidad-radicados-stock-almacen.xlsx'], ['entradas', 'trazabilidad-entradas-almacen', 'trazabilidad-entradas-almacen.xlsx']],
            array_map(fn (TrazabilidadAlmacenReport $report): array => [$report->value, $report->routeSegment(), $report->fileName()], TrazabilidadAlmacenReport::cases()),
        );
    }
}
