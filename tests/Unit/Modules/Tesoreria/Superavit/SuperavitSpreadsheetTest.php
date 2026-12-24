<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use App\Pdf\Issuer;
use Modules\Tesoreria\Superavit\SuperavitSearch;
use Modules\Tesoreria\Superavit\SuperavitSpreadsheet;
use PHPUnit\Framework\TestCase;

final class SuperavitSpreadsheetTest extends TestCase
{
    public function test_each_surplus_is_a_row_and_only_the_active_ones_add_up(): void
    {
        $row = ['agreement_label' => 'Decreto 44 de 2026', 'agreement_name' => 'ADICION', 'concept' => 'RECAUDO', 'date' => '2026-03-05', 'value' => 600.5, 'status' => 'S', 'status_label' => 'Activo'];

        $sheet = (new SuperavitSpreadsheet(new Issuer('Municipio', '1'), new SuperavitSearch(), [
            ['number' => 3] + $row,
            ['number' => 2, 'value' => 80.0, 'status' => 'N', 'status_label' => 'Anulado'] + $row,
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('SUPERÁVIT FISCAL', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Número', 'Fecha', 'Acto', 'Nombre del acto', 'Concepto', 'Valor', 'Estado'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame(['3', '05/03/2026', 'Decreto 44 de 2026', 'ADICION', 'RECAUDO', '600.50', 'ACTIVO'], $sheet->rangeToArray('A7:G7', null, false, true)[0]);
        $this->assertSame('ANULADO', $sheet->getCell('G8')->getValue());
        $this->assertSame('TOTAL 1 SUPERÁVIT ACTIVO', $sheet->getCell('A9')->getValue());
        $this->assertSame(600.5, (float) $sheet->getCell('F9')->getValue());
    }
}
