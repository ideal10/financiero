<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use App\Pdf\Issuer;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSearch;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSpreadsheet;
use PHPUnit\Framework\TestCase;

final class NotaBancariaSpreadsheetTest extends TestCase
{
    public function test_each_note_is_a_row_in_the_legacy_columns_and_the_total_counts_the_active_ones(): void
    {
        $sheet = (new NotaBancariaSpreadsheet(new Issuer('Municipio', '1'), new NotaBancariaSearch(from: '2026-03-01', to: '2026-03-31'), [
            ['number' => 3, 'date' => '2026-03-06', 'concept' => 'INTERESES', 'value' => 80.5, 'status' => 'S', 'status_label' => 'Activa'],
            ['number' => 2, 'date' => '2026-03-05', 'concept' => 'GMF', 'value' => 600.0, 'status' => 'R', 'status_label' => 'Reversada'],
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('NOTAS BANCARIAS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Nota bancaria', 'Fecha', 'Concepto', 'Valor', 'Estado'], $sheet->rangeToArray('A6:E6', null, false, false)[0]);
        $this->assertSame(['3', '06/03/2026', 'INTERESES', '80.50', 'ACTIVA'], $sheet->rangeToArray('A7:E7', null, false, true)[0]);
        $this->assertSame('REVERSADA', $sheet->getCell('E8')->getValue());
        $this->assertSame('TOTAL 2 NOTAS (ACTIVAS)', $sheet->getCell('A9')->getValue());
        $this->assertSame(80.5, (float) $sheet->getCell('D9')->getValue());
    }
}
