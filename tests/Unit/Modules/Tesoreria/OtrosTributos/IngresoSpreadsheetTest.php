<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use App\Pdf\Issuer;
use Modules\Tesoreria\OtrosTributos\Ingreso;
use Modules\Tesoreria\OtrosTributos\IngresoSearch;
use Modules\Tesoreria\OtrosTributos\IngresoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class IngresoSpreadsheetTest extends TestCase
{
    public function test_each_code_is_a_row_with_the_columns_of_the_list_and_the_account_state(): void
    {
        $sheet = (new IngresoSpreadsheet(new Issuer('Municipio', '1'), new IngresoSearch('conv'), [
            new Ingreso('57', 'CONVENIOS', 'S', '1.1.02', 'MUNICIPAL-PROPIO', 'Si', '13-DONACIONES', 'NORMAL', ''),
            new Ingreso('60', 'ESTAMPILLA', 'C', '', 'OTROS-PROPIO', '', '-', 'SGP', Ingreso::ACCOUNT_MISSING),
        ], '21/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('INGRESOS OTROS TRIBUTOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Código o nombre que empieza por: conv   ·   Generado el 21/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Nombre', 'Tipo', 'Presupuesto', 'Destino/Tercero', 'Afecta presupuesto', 'Concepto', 'Tipo ingreso', 'Observación'], $sheet->rangeToArray('A6:I6', null, false, false)[0]);
        $this->assertSame(['57', 'CONVENIOS', 'Simple', '1.1.02', 'MUNICIPAL-PROPIO', 'Si', '13-DONACIONES', 'NORMAL', null], $sheet->rangeToArray('A7:I7', null, false, false)[0]);
        $this->assertSame('Cuenta sin asignar', $sheet->getCell('I8')->getValue());
        $this->assertTrue($sheet->getStyle('B8')->getFont()->getBold());
    }
}
