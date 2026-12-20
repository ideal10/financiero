<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Pdf\Issuer;
use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use Modules\Presupuesto\Cdp\BusquedaCdpPdf;
use Modules\Presupuesto\Cdp\CdpEncontrado;
use PHPUnit\Framework\TestCase;

final class BusquedaCdpPdfTest extends TestCase
{
    public function test_the_pdf_lists_every_cdp_with_its_computed_balance_state_name_and_totals(): void
    {
        $rows = [
            new CdpEncontrado('2026', 12, '05/03/2026', 1000.5, 'S', 'Hacienda', 'Papeleria', 999.0, 400.25, false),
            new CdpEncontrado('2026', 11, '04/03/2026', 200, 'C', 'Gobierno', 'Aseo', 0, 0, true),
            new CdpEncontrado('2026', 10, '03/03/2026', 300, 'R', 'Gobierno', 'Viaticos', 0, 0, false),
        ];
        $filters = new BusquedaCdpFilters('aseo', '1', '2026-01-01', '2026-12-31');

        $text = $this->text(new BusquedaCdpPdf(new Issuer('Municipio de Prueba', '800000000'), $filters, $rows, null, 'jdoe', '10.0.0.1', '20/12/2026 09:00'));

        $this->assertStringContainsString('Del 01/01/2026 al 31/12/2026', $text);
        $this->assertStringContainsString('Papeleria', $text);
        $this->assertStringContainsString('400.25', $text, 'The balance is the one the screen computes.');
        $this->assertStringNotContainsString('999.00', $text, 'Not the stored ccpetcdp.saldo the legacy PDF printed.');
        $this->assertStringContainsString('Completo', $text);
        $this->assertStringContainsString('Reversado', $text);
        $this->assertStringContainsString('1,500.50', $text);
        $this->assertStringContainsString('aseo', $text);
    }

    public function test_without_rows_or_filters_it_still_renders(): void
    {
        $pdf = (new BusquedaCdpPdf(new Issuer('', ''), new BusquedaCdpFilters(), []))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function text(BusquedaCdpPdf $builder): string
    {
        $pdf = $builder->build();
        $pdf->setCompression(false);

        return $pdf->render()->Output('', 'S');
    }
}
