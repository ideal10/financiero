<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePrueba;

use Modules\Contabilidad\BalancePrueba\TrialBalanceLine;
use Modules\Contabilidad\BalancePrueba\TrialBalancePdf;
use Modules\Contabilidad\BalancePrueba\TrialBalanceReport;
use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use PHPUnit\Framework\TestCase;

final class TrialBalancePdfTest extends TestCase
{
    public function test_it_renders_a_one_page_balance(): void
    {
        $pdf = $this->pdf($this->report(10));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_balances_flow_onto_more_landscape_pages(): void
    {
        $pdf = $this->pdf($this->report(120));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
    }

    public function test_it_renders_without_lines_logo_printer_or_contact_details(): void
    {
        $report = TrialBalanceReport::fromRequest([]);
        $pdf = (new TrialBalancePdf(new Issuer('', ''), $report, '/nonexistent/logo.jpg'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_formats_the_amounts_as_the_balance_pdfs_print_them(): void
    {
        $this->assertSame('1.234.567,89', TrialBalancePdf::amount(1234567.891));
    }

    private function pdf(TrialBalanceReport $report): ListingPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return (new TrialBalancePdf($issuer, $report, null, 'jdoe', '10.0.0.1', '04/12/2026 14:30'))->build();
    }

    private function report(int $lineCount): TrialBalanceReport
    {
        $lines = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $lines[] = new TrialBalanceLine(
                '11050'.$index,
                'Depósitos en instituciones financieras, cuentas de ahorro de destinación específica',
                1000000.0,
                250000.0,
                125000.0,
                1125000.0,
            );
        }

        return new TrialBalanceReport('1', '9', '01/01/2026', '31/12/2026', 'ADMINISTRACIÓN', $lines, 1.0, 2.0, 3.0, 4.0);
    }
}
