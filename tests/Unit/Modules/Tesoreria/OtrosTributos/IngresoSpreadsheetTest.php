<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use App\Pdf\Issuer;
use Modules\Tesoreria\OtrosTributos\Ingreso;
use Modules\Tesoreria\OtrosTributos\IngresoSpreadsheet;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PHPUnit\Framework\TestCase;

final class IngresoSpreadsheetTest extends TestCase
{
    public function test_cada_ingreso_es_una_fila_con_su_situacion_y_lo_que_tiene_mal(): void
    {
        $sheet = (new IngresoSpreadsheet(new Issuer('Municipio', '1'), new FiltroListado('conv'), [
            new Ingreso('57', 'CONVENIOS', true, 'S', 'Normal', 'Propio', 'Municipal', 'Sí', ['13 - DONACIONES'], ['1.1.02', '1.1.03']),
            new Ingreso('60', 'ESTAMPILLA', true, 'C', 'Sgp', 'Sin definir', 'Otros', 'Sin definir', anomalias: [new Anomalia('A', 'Falta A.', true), new Anomalia('B', 'Revise B.', false)]),
            new Ingreso('61', 'VIEJO', false, 'C', 'Normal', 'Propio', 'Otros', 'No'),
        ], '21/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('INGRESOS OTROS TRIBUTOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Texto: conv   ·   Generado el 21/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Nombre', 'Tipo', 'Tipo de ingreso', 'Propio o de terceros', 'Destino', 'Afecta presupuesto', 'Conceptos contables', 'Cuentas presupuestales', 'Situación', 'Observación'], $sheet->rangeToArray('A6:K6', null, false, false)[0]);
        $this->assertSame(['57', 'CONVENIOS', 'Simple', 'Normal', 'Propio', 'Municipal', 'Sí', '13 - DONACIONES', '1.1.02, 1.1.03', 'Completa', null], $sheet->rangeToArray('A7:K7', null, false, false)[0]);
        $this->assertSame(['Con error', 'Falta A. Revise B.'], $sheet->rangeToArray('J8:K8', null, false, false)[0]);
        $this->assertSame('Inactiva', $sheet->getCell('J9')->getValue());
        $this->assertSame([false, true], [$sheet->getStyle('B7')->getFont()->getBold(), $sheet->getStyle('B8')->getFont()->getBold()]);
    }
}
