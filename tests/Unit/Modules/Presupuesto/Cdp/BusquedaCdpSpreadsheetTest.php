<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use Modules\Presupuesto\Cdp\BusquedaCdpSpreadsheet;
use Modules\Presupuesto\Cdp\CdpEncontrado;
use PHPUnit\Framework\TestCase;

final class BusquedaCdpSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_every_cdp_with_its_balance_state_name_and_totals(): void
    {
        $rows = [
            new CdpEncontrado('2026', 12, '05/03/2026', 1000.5, 'S', 'Hacienda', 'Papelería', 0, 400.25, false),
            new CdpEncontrado('2026', 11, '04/03/2026', 200, 'C', 'Gobierno', 'Aseo', 0, 0, true),
            new CdpEncontrado('2026', 10, '03/03/2026', 300, 'N', 'Gobierno', 'Viáticos', 0, 0, false),
        ];
        $filters = new BusquedaCdpFilters('aseo', '1', '2026-01-01', '2026-12-31', 'S');

        $sheet = (new BusquedaCdpSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $filters, $rows, '18/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('CERTIFICADOS DE DISPONIBILIDAD PRESUPUESTAL', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/12/2026 · Texto: aseo · Número: 1 · Estado: Activo · 3 CDP   ·   Generado el 18/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Vigencia', 'Número', 'Fecha', 'Solicita', 'Objeto', 'Valor', 'Saldo', 'Estado'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['2026', '12', 46086.0, 'Hacienda', 'Papelería', 1000.5, 400.25, 'Activo'], $sheet->rangeToArray('A7:H7', null, false, false)[0]);
        $this->assertSame('05/03/2026', $sheet->getCell('C7')->getFormattedValue());
        $this->assertSame(['Completo', 'Anulado'], [$sheet->getCell('H8')->getValue(), $sheet->getCell('H9')->getValue()]);
        $this->assertSame([1500.5, 400.25], [$sheet->getCell('F10')->getValue(), $sheet->getCell('G10')->getValue()]);
        $this->assertSame(ListingSpreadsheet::AMOUNT_FORMAT, $sheet->getStyle('F7')->getNumberFormat()->getFormatCode());
    }

    public function test_without_dates_it_says_every_date(): void
    {
        $sheet = (new BusquedaCdpSpreadsheet(new Issuer('', ''), new BusquedaCdpFilters(), [], '18/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Todas las fechas · 0 CDP', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }
}
