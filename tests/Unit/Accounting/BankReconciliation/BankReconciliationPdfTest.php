<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\BankReconciliation;

use App\Accounting\BankReconciliation\BankReconciliationLine;
use App\Accounting\BankReconciliation\BankReconciliationPdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class BankReconciliationPdfTest extends TestCase
{
    public function test_it_lays_out_the_rows_on_landscape_pages(): void
    {
        $lines = array_fill(0, 60, BankReconciliationLine::compute('111005001', 'BANCO DE BOGOTA CTA CTE 123-456', 1500.0, 1498.5, 1500.0));
        $pdf = new BankReconciliationPdf(new Issuer('Municipio', '1'), $lines, '01/10/2026', '31/10/2026', '11/12/2026', null, 'jdoe', '10.0.0.1');

        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_no_rows_as_the_legacy_one_did_before_a_search(): void
    {
        $pdf = new BankReconciliationPdf(new Issuer('', ''), [], '', '', '11/12/2026', '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
