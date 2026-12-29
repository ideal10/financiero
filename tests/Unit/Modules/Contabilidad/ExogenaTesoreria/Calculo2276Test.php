<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\Formato\Calculo2276;
use PHPUnit\Framework\TestCase;

final class Calculo2276Test extends TestCase
{
    public function test_payroll_lines_add_to_their_column_and_to_the_labor_income(): void
    {
        $totals = Calculo2276::totals([
            (object) ['concepto' => '101', 'tercero' => '200', 'valor' => 100],
            (object) ['concepto' => '105', 'tercero' => '100', 'valor' => 50],
            (object) ['concepto' => '101', 'tercero' => '200 ', 'valor' => 1],
            (object) ['concepto' => '999', 'tercero' => '300', 'valor' => 7],
        ], []);

        $this->assertSame(['100', '200'], array_column($totals, 'tercero'));
        $this->assertSame([0.0, 50.0, 50.0], [$totals[0]['pagoSalarios'], $totals[0]['honorario'], $totals[0]['rentasTrabajoPrension']]);
        $this->assertSame([101.0, 101.0], [$totals[1]['pagoSalarios'], $totals[1]['rentasTrabajoPrension']]);
    }

    public function test_a_1001_line_brings_its_withholding_and_some_codes_only_that(): void
    {
        $totals = Calculo2276::totals(
            [(object) ['concepto' => '119', 'tercero' => '100', 'valor' => 8]],
            [
                (object) ['concepto' => '106', 'tercero' => '100', 'valor' => 100, 'retefte' => 4],
                (object) ['concepto' => '125', 'tercero' => '100', 'valor' => 50, 'retefte' => 1],
                (object) ['concepto' => '5002', 'tercero' => '200', 'valor' => 9, 'retefte' => 1],
            ],
        );

        $this->assertSame(['100'], array_column($totals, 'tercero'));
        $this->assertSame([8.0, 100.0, 100.0, 5.0], [$totals[0]['aportesSalud'], $totals[0]['pagoPorServicio'], $totals[0]['rentasTrabajoPrension'], $totals[0]['retencionesFuenteRentas']]);
    }
}
