<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use App\Pdf\Issuer;
use Modules\Presupuesto\Rp\BusquedaRpFilters;
use Modules\Presupuesto\Rp\BusquedaRpSpreadsheet;
use Modules\Presupuesto\Rp\RpEncontrado;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class BusquedaRpSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_every_rp_with_its_third_party_state_name_and_total(): void
    {
        $rows = [
            new RpEncontrado('2026', 5, 10, '05/03/2026', '0900123', 'PAPELERIA SAS', 1000.5, 'S', 'Papelería'),
            new RpEncontrado('2026', 4, 10, '04/03/2026', '1006', 'JUAN  PEREZ ', 200, 'R', 'Aseo'),
            new RpEncontrado('2026', 3, 9, '03/03/2026', '1006', 'JUAN  PEREZ ', 300, 'N', 'Viáticos'),
        ];
        $filters = new BusquedaRpFilters(thirdParty: 'juan', dateFrom: '2026-01-01', dateTo: '2026-12-31');

        $sheet = (new BusquedaRpSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $filters, $rows, '18/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('REGISTROS PRESUPUESTALES', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/12/2026 · Tercero: juan · 3 RP   ·   Generado el 18/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Vigencia', 'Número', 'CDP', 'Fecha', 'Documento', 'Tercero', 'Objeto', 'Valor', 'Estado'], $sheet->rangeToArray('A6:I6', null, false, false)[0]);
        $this->assertSame('0900123', $sheet->getCell('E7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E7')->getDataType());
        $this->assertSame(['JUAN  PEREZ', 'Reversado', 'Anulado'], [$sheet->getCell('F8')->getValue(), $sheet->getCell('I8')->getValue(), $sheet->getCell('I9')->getValue()]);
        $this->assertSame(['TOTAL', 1500.5], [$sheet->getCell('A10')->getValue(), $sheet->getCell('H10')->getValue()]);
    }
}
