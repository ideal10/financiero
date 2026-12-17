<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\LibroMayor\GeneralLedgerCriteria;
use Modules\Contabilidad\LibroMayor\GeneralLedgerLine;
use Modules\Contabilidad\LibroMayor\GeneralLedgerPdf;
use Modules\Contabilidad\LibroMayor\GeneralLedgerResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class GeneralLedgerPdfTest extends TestCase
{
    public function test_the_pdf_lays_out_the_accounts_on_landscape_pages(): void
    {
        $lines = [];
        foreach (range(1, 120) as $account) {
            $lines[] = new GeneralLedgerLine((string) (111005000 + $account), 'CUENTA '.$account, 10.0, 0.0, 5.0, 0.0, 15.0, 0.0, true);
        }

        $pdf = (new GeneralLedgerPdf(new Issuer('Municipio', '1'), GeneralLedgerResult::fromLines($lines), new GeneralLedgerCriteria(5, 2026, 3), 'MARZO', '', null, 'jdoe', '10.0.0.1', '12/12/2026 10:00'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_the_pdf_renders_an_empty_report(): void
    {
        $pdf = (new GeneralLedgerPdf(new Issuer('', ''), GeneralLedgerResult::fromLines([]), new GeneralLedgerCriteria(1, 2026, 3), ''))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
