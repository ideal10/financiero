<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionSearch;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionSpreadsheet;
use PHPUnit\Framework\TestCase;

final class LiquidacionSpreadsheetTest extends TestCase
{
    public function test_each_settlement_is_a_row_and_the_total_is_the_one_of_the_current_ones(): void
    {
        $row = ['number' => 10, 'date' => '2026-03-01', 'concept' => 'ARRIENDO', 'third_party' => '0892', 'third_party_name' => 'META', 'value' => 1000.5, 'status' => 'P', 'status_label' => 'Pagada', 'collection' => 7, 'invoice' => 'AC-7'];
        $found = ['rows' => [$row, ['number' => 9, 'value' => 300.0, 'status' => 'N', 'status_label' => 'Anulada', 'collection' => null, 'invoice' => ''] + $row], 'total' => 2, 'amount' => 1000.5];
        $search = LiquidacionSearch::fromInput(['fecha_inicial' => '2026-03-01', 'estado' => 'P']);

        $sheet = (new LiquidacionSpreadsheet(new Issuer('Municipio', '1'), $search, $found, '23/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('Estado: Pagada   ·   Desde 01/03/2026   ·   Generado el 23/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Número', 'Fecha', 'Concepto', 'CC/NIT', 'Tercero', 'Recibo de caja', 'Factura', 'Valor', 'Estado'], $sheet->rangeToArray('A6:I6', null, false, false)[0]);
        $this->assertSame(['10', '01/03/2026', 'ARRIENDO', '0892', 'META', '7', 'AC-7', '1,000.50', 'PAGADA'], $sheet->rangeToArray('A7:I7', null, false, true)[0]);
        $this->assertSame('TOTAL 2 LIQUIDACIONES (VIGENTES)', $sheet->getCell('A9')->getValue());
        $this->assertSame(1000.5, (float) $sheet->getCell('H9')->getValue());
    }

    public function test_the_label_says_which_filters_were_applied(): void
    {
        $dates = ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31'];

        $this->assertStringContainsString('Recibo de caja: 5', LiquidacionSearch::fromInput(['recibo' => '5'] + $dates)->label());
        $this->assertStringNotContainsString('31/03/2026', LiquidacionSearch::fromInput(['recibo' => '5'] + $dates)->label());
        $this->assertStringContainsString('Liquidación: 9', LiquidacionSearch::fromInput(['numero' => '9', 'texto' => 'x'])->label());
        $this->assertSame(['5', null], [(string) LiquidacionSearch::fromInput(['recibo' => '5'])->allPages()->receipt, LiquidacionSearch::fromInput([])->allPages()->perPage]);
    }
}
