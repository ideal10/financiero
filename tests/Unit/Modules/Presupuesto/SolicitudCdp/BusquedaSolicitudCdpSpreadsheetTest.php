<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use App\Pdf\Issuer;
use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpFilters;
use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpSpreadsheet;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpEncontrada;
use PHPUnit\Framework\TestCase;

final class BusquedaSolicitudCdpSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_every_request_with_its_value_cdp_state_name_and_total(): void
    {
        $rows = [
            new SolicitudCdpEncontrada(2, '2026', 12, '05/03/2026', '03/07/2026', 'Gobierno', 'Aseo', 1000.5, 'S'),
            new SolicitudCdpEncontrada(1, '2026', 11, '04/03/2026', '02/07/2026', 'Hacienda', 'Papelería', 200, 'A', 7),
            new SolicitudCdpEncontrada(3, '2026', 10, '03/03/2026', '01/07/2026', 'Hacienda', 'Viáticos', 300, 'N'),
        ];

        $sheet = (new BusquedaSolicitudCdpSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), new BusquedaSolicitudCdpFilters('2026', dateFrom: '2026-03-01'), $rows, '18/12/2026 09:00'))
            ->build()->getActiveSheet();

        $this->assertSame('SOLICITUDES DE CDP', $sheet->getCell('B3')->getValue());
        $this->assertSame('Vigencia 2026 · Desde el 01/03/2026 · 3 solicitudes   ·   Generado el 18/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Vigencia', 'Número', 'Fecha solicitud', 'Vencimiento', 'Área solicitante', 'Objeto', 'Valor', 'CDP', 'Estado'], $sheet->rangeToArray('A6:I6', null, false, false)[0]);
        $this->assertSame('05/03/2026', $sheet->getCell('C7')->getFormattedValue());
        $this->assertSame(['Pendiente', '7', 'Aprobado', 'Anulado'], [$sheet->getCell('I7')->getValue(), (string) $sheet->getCell('H8')->getValue(), $sheet->getCell('I8')->getValue(), $sheet->getCell('I9')->getValue()]);
        $this->assertSame(['TOTAL', 1500.5], [$sheet->getCell('A10')->getValue(), $sheet->getCell('G10')->getValue()]);
    }
}
