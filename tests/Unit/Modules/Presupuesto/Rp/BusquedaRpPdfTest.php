<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use App\Pdf\Issuer;
use Modules\Presupuesto\Rp\BusquedaRpFilters;
use Modules\Presupuesto\Rp\BusquedaRpPdf;
use Modules\Presupuesto\Rp\RpEncontrado;
use PHPUnit\Framework\TestCase;

final class BusquedaRpPdfTest extends TestCase
{
    public function test_the_pdf_lists_every_rp_with_its_third_party_state_name_and_total(): void
    {
        $rows = [
            new RpEncontrado('2026', 5, 10, '05/03/2026', '0900123', 'PAPELERIA SAS', 1000.5, 'S', 'Papeleria'),
            new RpEncontrado('2026', 4, 10, '04/03/2026', '1006', 'JUAN  PEREZ ', 200, 'R', 'Aseo'),
            new RpEncontrado('2026', 3, 9, '03/03/2026', '1006', 'JUAN  PEREZ ', 300, 'N', 'Viaticos'),
        ];
        $filters = new BusquedaRpFilters(thirdParty: 'juan', dateFrom: '2026-01-01', dateTo: '2026-12-31');

        $pdf = (new BusquedaRpPdf(new Issuer('Municipio de Prueba', '800000000'), $filters, $rows, null, 'jdoe', '10.0.0.1', '20/12/2026 09:00'))->build();
        $pdf->setCompression(false);
        $text = $pdf->render()->Output('', 'S');

        $this->assertStringContainsString('Del 01/01/2026 al 31/12/2026', $text);
        $this->assertStringContainsString('0900123', $text, 'The third party document, which the legacy PDF left out.');
        $this->assertStringContainsString('PAPELERIA SAS', $text);
        $this->assertStringContainsString('Reversado', $text);
        $this->assertStringContainsString('Anulado', $text);
        $this->assertStringContainsString('1,500.50', $text);
        $this->assertStringContainsString('juan', $text);
    }

    public function test_without_rows_or_filters_it_still_renders(): void
    {
        $pdf = (new BusquedaRpPdf(new Issuer('', ''), new BusquedaRpFilters(), []))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
