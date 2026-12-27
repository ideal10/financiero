<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\Obligacion\ObligacionSearch;
use Modules\Tesoreria\Obligacion\ObligacionSpreadsheet;
use PHPUnit\Framework\TestCase;

final class ObligacionSpreadsheetTest extends TestCase
{
    public function test_una_fila_por_obligacion_y_el_total_de_las_vigentes(): void
    {
        $row = ['number' => 3, 'date' => '2026-03-06', 'rp' => 70, 'third_party' => '900', 'third_party_name' => 'ANA', 'concept' => '=PAGO', 'value' => 600.5, 'withheld' => 54.0, 'net' => 546.5, 'balance' => 0.0, 'payment' => '9', 'status' => 'P', 'status_label' => 'Pagada'];
        $sheet = (new ObligacionSpreadsheet(new Issuer('Municipio', '1'), new ObligacionSearch(rp: 70), [
            $row,
            ['number' => 2, 'status' => 'N', 'status_label' => 'Anulada'] + $row,
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame(['3', '06/03/2026', '70', '900', 'ANA', '=PAGO', '600.50', '54.00', '546.50', '0.00', '9', 'PAGADA'], $sheet->rangeToArray('A7:L7', null, false, true)[0]);
        $this->assertFalse($sheet->getCell('F7')->isFormula());
        $this->assertSame('ANULADA', $sheet->getCell('L8')->getValue());
        $this->assertSame('TOTAL 1 OBLIGACIÓN VIGENTE', $sheet->getCell('A9')->getValue());
        $this->assertSame([600.5, 54.0, 546.5], array_map(static fn (string $cell): float => (float) $sheet->getCell($cell)->getValue(), ['G9', 'H9', 'I9']));
    }
}
