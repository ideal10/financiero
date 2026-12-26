<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Consignacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\Consignacion\ConsignacionDetail;
use Modules\Tesoreria\Consignacion\ConsignacionPdf;
use Modules\Tesoreria\Consignacion\ConsignacionSearch;
use Modules\Tesoreria\Consignacion\ConsignacionSpreadsheet;
use PHPUnit\Framework\TestCase;

final class ConsignacionPrintTest extends TestCase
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

    public function test_the_sheet_leaves_the_annulled_ones_out_of_the_total(): void
    {
        $row = ['number' => 6, 'date' => '2026-03-20', 'concept' => 'PREDIAL', 'accounts' => '123-45', 'transactions' => '00012', 'value' => 1500.5, 'status' => 'S', 'status_label' => 'Activa'];
        $sheet = (new ConsignacionSpreadsheet(
            new Issuer('MUNICIPIO', '1'),
            new ConsignacionSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'),
            [$row, [...$row, 'number' => 5, 'status' => 'N', 'status_label' => 'Anulada']],
            '25/12/2026 10:30',
        ))->build()->getActiveSheet();

        $this->assertSame(['Número', 'Fecha', 'Concepto', 'Transacción', 'Cuenta bancaria', 'Valor', 'Estado'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame(['6', '20/03/2026', 'PREDIAL', '00012', '123-45', '1,500.50', 'Activa'], $sheet->rangeToArray('A7:G7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 CONSIGNACIÓN', $sheet->getCell('A9')->getValue());
        $this->assertSame(1500.5, $sheet->getCell('F9')->getValue());
        $this->assertSame('1 consignación anulada, fuera del total', $sheet->getCell('A10')->getValue());
    }

    public function test_the_filters_in_words(): void
    {
        $this->assertStringContainsString('123-45', (new ConsignacionSearch(account: '123-45'))->label());
        $this->assertStringContainsString('Anulada', (new ConsignacionSearch(status: 'N'))->label());
        $this->assertStringNotContainsString('123-45', (new ConsignacionSearch(number: 7, account: '123-45'))->label());
    }

    private function pdf(int $lines, string $status = 'S'): ConsignacionPdf
    {
        $line = ['transaction' => '00012', 'cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'account' => '111005', 'account_number' => '123-45', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'value' => 1000.0];

        return new ConsignacionPdf(
            new Issuer('Municipio', '1'),
            new ConsignacionDetail(5, '2026-03-10', '2026', $status, 'PREDIAL', array_fill(0, $lines, $line)),
            'mil PESOS M/CTE',
            null,
            'jdoe',
            '10.0.0.1',
            dirname(__DIR__, 5).'/assets/img/anulado.png',
        );
    }
}
