<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal;

use App\Pdf\Issuer;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalDetail;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalPdf;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalSearch;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalSpreadsheet;
use PHPUnit\Framework\TestCase;

final class EgresoNoPresupuestalPrintTest extends TestCase
{
    public function test_the_pdf_fits_one_page_and_grows_with_its_lines(): void
    {
        $short = $this->pdf(3)->render();
        $long = $this->pdf(80)->render();

        $this->assertSame(1, $short->getNumPages());
        $this->assertStringStartsWith('%PDF-', $short->Output('', 'S'));
        $this->assertGreaterThan(1, $long->getNumPages());
    }

    public function test_an_annulled_one_carries_the_watermark(): void
    {
        $this->assertGreaterThan(strlen($this->pdf(2)->render()->Output('', 'S')), strlen($this->pdf(2, 'N')->render()->Output('', 'S')));
    }

    public function test_the_sheet_leaves_the_annulled_ones_out_of_the_totals(): void
    {
        $row = ['number' => 6, 'date' => '2026-03-20', 'third_party' => '0900', 'third_party_name' => 'DIAN', 'concept' => 'PAGO', 'account' => '111006', 'payment' => 'Cheque', 'document' => '0055', 'value' => 1000.5, 'withheld' => 100.0, 'net' => 900.5, 'status' => 'S', 'status_label' => 'Activo'];
        $sheet = (new EgresoNoPresupuestalSpreadsheet(
            new Issuer('MUNICIPIO', '1'),
            new EgresoNoPresupuestalSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'),
            [$row, [...$row, 'number' => 5, 'status' => 'N', 'status_label' => 'Anulado']],
            '25/12/2026 10:30',
        ))->build()->getActiveSheet();

        $this->assertSame(['6', '20/03/2026', '0900', 'DIAN', 'PAGO', 'Cheque', '111006', '0055', '1,000.50', '100.00', '900.50', 'Activo'], $sheet->rangeToArray('A7:L7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 EGRESO', $sheet->getCell('A9')->getValue());
        $this->assertSame([1000.5, 100.0, 900.5], array_map(static fn (string $cell): float => (float) $sheet->getCell($cell)->getValue(), ['I9', 'J9', 'K9']));
        $this->assertSame('1 egreso anulado, fuera del total', $sheet->getCell('A10')->getValue());
    }

    public function test_the_filters_in_words(): void
    {
        $this->assertStringContainsString('R-01', (new EgresoNoPresupuestalSearch(paid: 'R-01'))->label());
        $this->assertStringContainsString('Anulado', (new EgresoNoPresupuestalSearch(status: 'N'))->label());
        $this->assertStringNotContainsString('111006', (new EgresoNoPresupuestalSearch(number: 7, account: '111006'))->label());
    }

    private function pdf(int $lines, string $status = 'S'): EgresoNoPresupuestalPdf
    {
        $line = ['kind' => 'R', 'code' => '01', 'name' => 'RETEFUENTE', 'account' => '243601', 'cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'value' => 1000.0];

        return new EgresoNoPresupuestalPdf(
            new Issuer('Municipio', '1'),
            new EgresoNoPresupuestalDetail(5, '2026-03-10', $status, 'PAGO', '900', 'DIAN', 'CSF', 'transferencia', '111006', '678-90', 'BANCOLOMBIA', 'TR-9', '', '045', '2026-03-01', '', 1000.0 * $lines, array_fill(0, $lines, $line), [['id' => '7', 'code' => '07', 'name' => 'ESTAMPILLA', 'value' => 100.0, 'is_own' => true]]),
            'mil PESOS M/CTE',
            null,
            'jdoe',
            '10.0.0.1',
            dirname(__DIR__, 5).'/assets/img/anulado.png',
            budget: [['rubro' => '1.1.01-1.2.1-16-1-CSF', 'rubro_name' => 'ESTAMPILLA', 'source' => '1.2.1', 'source_name' => 'PROPIOS', 'value' => 100.0]],
        );
    }
}
