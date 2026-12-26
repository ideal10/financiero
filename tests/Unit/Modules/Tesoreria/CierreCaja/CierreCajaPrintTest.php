<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use App\Pdf\Issuer;
use Modules\Tesoreria\CierreCaja\CierreCajaDetail;
use Modules\Tesoreria\CierreCaja\CierreCajaPdf;
use Modules\Tesoreria\CierreCaja\CierreCajaRecibosSpreadsheet;
use Modules\Tesoreria\CierreCaja\CierreCajaSearch;
use Modules\Tesoreria\CierreCaja\CierreCajaSpreadsheet;
use Modules\Tesoreria\CierreCaja\RecaudoDia;
use Modules\Tesoreria\CierreCaja\ReciboDia;
use PHPUnit\Framework\TestCase;

final class CierreCajaPrintTest extends TestCase
{
    public function test_the_pdf_fits_one_page_and_grows_with_its_receipts(): void
    {
        $short = $this->pdf(2)->render();

        $this->assertSame(1, $short->getNumPages());
        $this->assertStringStartsWith('%PDF-', $short->Output('', 'S'));
        $this->assertGreaterThan(1, $this->pdf(80)->render()->getNumPages());
    }

    public function test_an_annulled_one_carries_the_watermark(): void
    {
        $this->assertGreaterThan(strlen($this->pdf(2)->render()->Output('', 'S')), strlen($this->pdf(2, 'N')->render()->Output('', 'S')));
    }

    public function test_the_search_sheet_leaves_the_annulled_ones_out_of_the_totals(): void
    {
        $row = ['number' => 6, 'date' => '2026-03-20', 'recorded_on' => '2026-03-21', 'cash' => 100.0, 'bank' => 50.0, 'collected' => 150.0, 'counted' => 140.0, 'difference' => -10.0, 'user' => 'ANA', 'observation' => '=1+1', 'status' => 'S', 'status_label' => 'Cerrado'];
        $sheet = (new CierreCajaSpreadsheet(new Issuer('MUNICIPIO', '1'), new CierreCajaSearch(), [$row, [...$row, 'number' => 5, 'status' => 'N', 'status_label' => 'Anulado']], '26/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame(['6', '20/03/2026', '21/03/2026', '100.00', '50.00', '150.00', '140.00', '-10.00', 'ANA', '=1+1', 'Cerrado'], $sheet->rangeToArray('A7:K7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 CIERRE', $sheet->getCell('A9')->getValue());
        $this->assertSame(150.0, $sheet->getCell('F9')->getValue());
        $this->assertSame('1 cierre anulado, fuera de los totales', $sheet->getCell('A10')->getValue());
        // Un texto que empieza por = no es una fórmula.
        $this->assertSame('s', $sheet->getCell('J7')->getDataType());
    }

    public function test_the_sheet_of_one_lists_its_receipts_by_income(): void
    {
        $spreadsheet = new CierreCajaRecibosSpreadsheet(new Issuer('MUNICIPIO', '1'), $this->detail('S'), $this->day(2), '26/12/2026 10:30');
        $sheet = $spreadsheet->build()->getActiveSheet();

        $this->assertSame('cierre_de_caja_7.xlsx', $spreadsheet->fileName());
        $this->assertSame(['1', '9', 'Otros', '15', 'CERTIFICADO', 'Caja', '100.00', 'Activo'], $sheet->rangeToArray('A7:H7', null, false, true)[0]);
        $this->assertSame('Anulado', $sheet->getCell('H9')->getValue());
        $this->assertSame(200.0, $sheet->getCell('G10')->getValue());
    }

    public function test_the_filters_in_words(): void
    {
        $this->assertStringContainsString('Con diferencia', (new CierreCajaSearch(balance: '1'))->label());
        $this->assertStringNotContainsString('Con diferencia', (new CierreCajaSearch(number: 7, balance: '1'))->label());
    }

    private function pdf(int $receipts, string $status = 'S'): CierreCajaPdf
    {
        return new CierreCajaPdf(new Issuer('Municipio', '1'), $this->detail($status), $this->day($receipts), null, 'jdoe', '10.0.0.1', dirname(__DIR__, 5).'/assets/img/anulado.png');
    }

    private function detail(string $status): CierreCajaDetail
    {
        return new CierreCajaDetail(7, '2026-03-10', '2026-03-10', '2026', $status, 150.0, 0.0, 0.0, 50.0, 200.0, 150.0, 50.0, 0.0, 0.0, 200.0, 'ANA', 'Sin novedad', [['code' => '15', 'name' => 'CERTIFICADO', 'value' => 200.0]]);
    }

    private function day(int $receipts): RecaudoDia
    {
        $receipt = static fn (int $number): ReciboDia => new ReciboDia($number, '9', 'Otros', ReciboDia::OTHER, 'CERTIFICADO', true, 100.0, [['code' => '15', 'name' => 'CERTIFICADO', 'value' => 100.0]]);

        return new RecaudoDia('2026-03-10', array_map($receipt, range(1, $receipts)), [$receipt(900)], 1, 900);
    }
}
