<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use App\Pdf\Issuer;
use Modules\Tesoreria\Superavit\SuperavitSearch;
use Modules\Tesoreria\Superavit\SuperavitSpreadsheet;
use PHPUnit\Framework\TestCase;

final class SuperavitSpreadsheetTest extends TestCase
{
    public function test_each_surplus_is_a_row_in_the_legacy_columns_with_the_total(): void
    {
        $sheet = (new SuperavitSpreadsheet(new Issuer('Municipio', '1'), new SuperavitSearch(agreement: '5', dateFrom: '2026-03-01', dateTo: '2026-03-31'), [
            ['number' => 1, 'agreement' => 5, 'concept' => 'RECAUDO', 'date' => '2026-03-05', 'value' => 600.0],
            ['number' => 3, 'agreement' => 5, 'concept' => 'OTRO', 'date' => '2026-03-06', 'value' => 80.5],
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('SUPERÁVIT CCPET', $sheet->getCell('B3')->getValue());
        $this->assertSame('Acuerdo: 5   ·   Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['ID', 'Acuerdo', 'Concepto', 'Fecha', 'Valor', 'Estado'], $sheet->rangeToArray('A6:F6', null, false, false)[0]);
        $this->assertSame(['1', '5', 'RECAUDO', '05/03/2026', '600.00', 'ACTIVO'], $sheet->rangeToArray('A7:F7', null, false, true)[0]);
        $this->assertSame('TOTAL 2 SUPERÁVIT', $sheet->getCell('A9')->getValue());
        $this->assertSame(680.5, (float) $sheet->getCell('E9')->getValue());
    }
}
