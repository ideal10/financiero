<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use App\Pdf\Issuer;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\RetencionPago\RetencionPagoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class RetencionPagoSpreadsheetTest extends TestCase
{
    public function test_each_withholding_is_a_row_with_the_columns_of_the_list(): void
    {
        $row = ['code' => '1', 'name' => 'ICA', 'active' => true, 'type_label' => 'Compuesto', 'value' => 2.5, 'owner' => 'Propia', 'accounts' => ['1.1.01', '1.1.02'], 'anomalies' => []];
        $anomalies = [['type' => 'A', 'message' => 'Falta A.', 'error' => true], ['type' => 'B', 'message' => 'Revise B.', 'error' => false]];
        $sheet = (new RetencionPagoSpreadsheet(new Issuer('Municipio', '1'), new FiltroListado('ica'), [
            $row,
            [...$row, 'code' => '2', 'anomalies' => $anomalies],
            [...$row, 'code' => '3', 'anomalies' => [$anomalies[1]]],
            [...$row, 'code' => '4', 'active' => false, 'anomalies' => $anomalies],
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('RETENCIONES DE PAGO', $sheet->getCell('B3')->getValue());
        $this->assertSame('Texto: ica   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Nombre', 'Valor (%)', 'Propia o de terceros', 'Tipo', 'Cuentas presupuestales', 'Situación', 'Observación'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['1', 'ICA', '2.5', 'Propia', 'Compuesto', '1.1.01, 1.1.02', 'Completa', null], $sheet->rangeToArray('A7:H7', null, false, false)[0]);
        $this->assertSame([['Con error'], ['Por revisar'], ['Inactiva']], $sheet->rangeToArray('G8:G10', null, false, false));
        $this->assertSame('Falta A. Revise B.', $sheet->getCell('H8')->getValue());
    }
}
