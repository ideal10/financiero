<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroDiario;

use Modules\Contabilidad\LibroDiario\GeneralJournalCriteria;
use Modules\Contabilidad\LibroDiario\GeneralJournalEntry;
use Modules\Contabilidad\LibroDiario\GeneralJournalOrder;
use Modules\Contabilidad\LibroDiario\GeneralJournalPdf;
use Modules\Contabilidad\LibroDiario\GeneralJournalResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class GeneralJournalPdfTest extends TestCase
{
    public function test_it_lays_out_the_lines_on_landscape_pages(): void
    {
        $entries = [];
        foreach (range(1, 80) as $day) {
            $date = sprintf('2026-03-%02d', $day % 28 + 1);
            $entries[] = new GeneralJournalEntry(true, $date, $date, '5', 'Recibo', '2', (string) $day, '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', 100.0, 0.0, $day * 100.0, 0.0);
        }

        $pdf = (new GeneralJournalPdf(new Issuer('Municipio', '1'), new GeneralJournalResult($entries, 8000.0, 0.0), new GeneralJournalCriteria(2026, 3), 'MARZO', 'Fecha', null, 'jdoe', '10.0.0.1', '12/12/2026 10:00'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_summarized_report(): void
    {
        $pdf = (new GeneralJournalPdf(new Issuer('', ''), new GeneralJournalResult([], 0.0, 0.0), new GeneralJournalCriteria(2026, 3, GeneralJournalOrder::ByAccount, true), '', ''))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
