<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use App\Pdf\Issuer;
use Modules\Contratacion\RegistroContrato\BusquedaRegistroContratoSpreadsheet;
use Modules\Contratacion\RegistroContrato\RegistroContratoEncontrado;
use Modules\Contratacion\RegistroContrato\RegistroContratoSearch;
use PHPUnit\Framework\TestCase;

final class BusquedaRegistroContratoSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_every_registration_and_totals_the_ones_not_annulled(): void
    {
        $rows = [
            new RegistroContratoEncontrado(3, '2026', 12, '4', '05/03/2026', 10, 'C-4', '', 'S-4', '900123', 'PAPELERIA SAS', 'Papel', 1000.5, 'A', '9, 12'),
            new RegistroContratoEncontrado(2, '2026', 11, '', '04/03/2026', 9, '', '45', '', '1006', 'JUAN PEREZ', 'Viáticos', 200, 'S'),
            new RegistroContratoEncontrado(1, '2026', 10, '', '03/03/2026', 8, 'C-1', '', '', '1006', 'JUAN PEREZ', 'Aseo', 300, 'N'),
        ];

        $sheet = (new BusquedaRegistroContratoSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), new RegistroContratoSearch(dateFrom: '2026-03-01'), $rows, '27/12/2026 09:00'))
            ->build()->getActiveSheet();

        $this->assertSame('Desde 01/03/2026   ·   3 registros   ·   Generado el 27/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Vigencia', 'Consecutivo', 'Adición al', 'Fecha', 'CDP', 'RP', 'Contrato', 'Acto', 'Código SECOP', 'Documento', 'Contratista', 'Objeto', 'Valor', 'Estado'], $sheet->rangeToArray('A6:N6', null, false, false)[0]);
        $this->assertSame(['4', '9, 12', 'Con RP', 'Pendiente de RP', 'Anulado'], [(string) $sheet->getCell('C7')->getValue(), $sheet->getCell('F7')->getValue(), $sheet->getCell('N7')->getValue(), $sheet->getCell('N8')->getValue(), $sheet->getCell('N9')->getValue()]);
        $this->assertSame(['TOTAL SIN ANULADOS', 1200.5], [$sheet->getCell('A10')->getValue(), $sheet->getCell('M10')->getValue()]);
    }
}
