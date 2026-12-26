<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use App\Pdf\Issuer;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSearch;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSpreadsheet;
use PHPUnit\Framework\TestCase;

final class NotaBancariaSpreadsheetTest extends TestCase
{
    public function test_una_fila_por_nota_y_el_total_de_las_activas(): void
    {
        $sheet = (new NotaBancariaSpreadsheet(new Issuer('Municipio', '1'), new NotaBancariaSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'), [
            ['number' => 3, 'date' => '2026-03-06', 'concept' => '=INTERESES', 'documents' => '01', 'accounts' => '678', 'charges' => '04', 'value' => 80.5, 'status' => 'S', 'status_label' => 'Activa'],
            ['number' => 2, 'date' => '2026-03-05', 'concept' => 'GMF', 'documents' => '01', 'accounts' => '123-45', 'charges' => '01', 'value' => 600.0, 'status' => 'R', 'status_label' => 'Reversada'],
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('NOTAS BANCARIAS', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Nota bancaria', 'Fecha', 'Concepto', 'Doc. banco', 'Cuenta bancaria', 'Gasto o ingreso', 'Valor', 'Estado'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['3', '06/03/2026', '=INTERESES', '01', '678', '04', '80.50', 'ACTIVA'], $sheet->rangeToArray('A7:H7', null, false, true)[0]);
        $this->assertFalse($sheet->getCell('C7')->isFormula());
        $this->assertSame('REVERSADA', $sheet->getCell('H8')->getValue());
        $this->assertSame('TOTAL 1 NOTA ACTIVA', $sheet->getCell('A9')->getValue());
        $this->assertSame(80.5, (float) $sheet->getCell('G9')->getValue());
    }
}
