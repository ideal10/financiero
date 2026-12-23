<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use App\Pdf\Issuer;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionSearch;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionSpreadsheet;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionSpreadsheetTest extends TestCase
{
    public function test_each_refund_is_a_row_and_the_annulled_ones_are_out_of_the_total(): void
    {
        $sheet = (new DevolucionComisionSpreadsheet(new Issuer('Municipio', '1'), new DevolucionComisionSearch('900', '2026-03-01', '2026-03-31'), [
            ['number' => 2, 'date' => '2026-03-05', 'obligation' => '12', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'bank_account_number' => '123-45', 'obligation_value' => 300.0, 'value' => 50.0, 'detail' => 'X', 'status' => 'N'],
            ['number' => 1, 'date' => '2026-03-01', 'obligation' => '10', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'bank_account_number' => '123-45', 'obligation_value' => 900.0, 'value' => 200.0, 'detail' => 'REINTEGRO', 'status' => 'S'],
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('DEVOLUCIONES DE COMISIÓN', $sheet->getCell('B3')->getValue());
        $this->assertSame('Buscar: 900   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Consecutivo', 'Fecha', 'Obligación', 'Documento', 'Beneficiario', 'Cuenta bancaria', 'Valor obligación', 'Valor devolución', 'Detalle', 'Estado'],
            $sheet->rangeToArray('A6:J6', null, false, false)[0],
        );
        $this->assertSame(['2', '05/03/2026', '12', '900', 'ANA PEREZ', '123-45', '300.00', '50.00', 'X', 'Anulado'], $sheet->rangeToArray('A7:J7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 DEVOLUCIÓN', $sheet->getCell('A9')->getValue());
        $this->assertSame([900.0, 200.0], [(float) $sheet->getCell('G9')->getValue(), (float) $sheet->getCell('H9')->getValue()]);
    }

    public function test_the_filters_are_listed_as_searched(): void
    {
        $label = fn (DevolucionComisionSearch $search): string => (string) (new DevolucionComisionSpreadsheet(new Issuer('M', '1'), $search, [], ''))->build()->getActiveSheet()->getCell('B4')->getValue();

        $this->assertStringContainsString('Estado: Anulado', $label(new DevolucionComisionSearch(status: 'N')));
        $this->assertStringContainsString('Desde 01/03/2026', $label(new DevolucionComisionSearch(dateFrom: '2026-03-01')));
        $this->assertStringContainsString('Hasta 31/03/2026', $label(new DevolucionComisionSearch(dateTo: '2026-03-31')));
    }
}
