<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use App\Pdf\Issuer;
use Modules\Tesoreria\RetencionPago\RetencionPagoSearch;
use Modules\Tesoreria\RetencionPago\RetencionPagoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class RetencionPagoSpreadsheetTest extends TestCase
{
    public function test_each_withholding_is_a_row_with_the_columns_of_the_list(): void
    {
        $sheet = (new RetencionPagoSpreadsheet(new Issuer('Municipio', '1'), new RetencionPagoSearch('ica'), [
            ['code' => '1', 'name' => 'ICA', 'type' => 'C', 'type_label' => 'Compuesto', 'status' => 'S', 'account' => '1.1.01', 'classifier_account' => 'C-1'],
            ['code' => '2', 'name' => 'RETEICA', 'type' => 'S', 'type_label' => 'Simple', 'status' => 'N', 'account' => '', 'classifier_account' => ''],
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('RETENCIONES DE PAGO', $sheet->getCell('B3')->getValue());
        $this->assertSame('Texto: ica   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Nombre', 'Cuenta presupuestal', 'Cuenta clasificadora', 'Tipo', 'Estado'], $sheet->rangeToArray('A6:F6', null, false, false)[0]);
        $this->assertSame(['1', 'ICA', '1.1.01', 'C-1', 'Compuesto', 'ACTIVO'], $sheet->rangeToArray('A7:F7', null, false, true)[0]);
        $this->assertSame('INACTIVO', $sheet->getCell('F8')->getValue());
    }
}
