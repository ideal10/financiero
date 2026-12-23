<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\VentaBienesServicios;

use App\Pdf\Issuer;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\VentaBienesServicios\IngresoVenta;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaSpreadsheet;
use PHPUnit\Framework\TestCase;

final class IngresoVentaSpreadsheetTest extends TestCase
{
    public function test_each_income_is_a_row_with_its_state_and_what_is_missing(): void
    {
        $sheet = (new IngresoVentaSpreadsheet(new Issuer('Municipio', '1'), new FiltroListado('arr'), [
            new IngresoVenta('01', 'ARRIENDO', true, 'Normal', '13 - DONACIONES', '1.1.01', ['1.2.1', '1.3']),
            new IngresoVenta('02', 'OTRO', true, 'SGR', '', '', [], [new Anomalia('A', 'Falta A.', true), new Anomalia('B', 'Revise B.', false)]),
        ], '22/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('Texto: arr   ·   Generado el 22/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Nombre', 'Tipo de ingreso', 'Concepto contable', 'Cuenta presupuestal', 'Fuentes', 'Situación', 'Observación'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['01', 'ARRIENDO', 'Normal', '13 - DONACIONES', '1.1.01', '1.2.1, 1.3', 'Completa', null], $sheet->rangeToArray('A7:H7', null, false, false)[0]);
        $this->assertSame(['Con error', 'Falta A. Revise B.'], $sheet->rangeToArray('G8:H8', null, false, false)[0]);
        $this->assertTrue($sheet->getStyle('B8')->getFont()->getBold());
    }
}
