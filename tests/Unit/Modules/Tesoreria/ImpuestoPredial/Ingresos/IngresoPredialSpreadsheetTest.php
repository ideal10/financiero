<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use App\Pdf\Issuer;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredial;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialSearch;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialSpreadsheet;
use PHPUnit\Framework\TestCase;

final class IngresoPredialSpreadsheetTest extends TestCase
{
    public function test_each_code_is_a_row_with_the_columns_of_the_list(): void
    {
        $sheet = (new IngresoPredialSpreadsheet(new Issuer('Municipio', '1'), new IngresoPredialSearch('predial'), [
            new IngresoPredial('01', 'IMPUESTO PREDIAL URBANO', '1.1.01.01', '20', 'NORMAL', 'S'),
            new IngresoPredial('10', 'SOBRETASA', '', '', 'SGP', 'N'),
        ], '21/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('INGRESOS PREDIAL', $sheet->getCell('B3')->getValue());
        $this->assertSame('Código o nombre: predial   ·   Generado el 21/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Nombre', 'Presupuesto', 'Concepto', 'Tipo ingreso', 'Estado'], $sheet->rangeToArray('A6:F6', null, false, false)[0]);
        $this->assertSame(['01', 'IMPUESTO PREDIAL URBANO', '1.1.01.01', '20', 'NORMAL', 'ACTIVO'], $sheet->rangeToArray('A7:F7', null, false, true)[0]);
        $this->assertSame('INACTIVO', $sheet->getCell('F8')->getValue());
    }
}
