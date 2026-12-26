<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoTerceros;

use App\Pdf\Issuer;
use Modules\Tesoreria\PagoTerceros\ConceptoPago;
use Modules\Tesoreria\PagoTerceros\OrigenPago;
use Modules\Tesoreria\PagoTerceros\PagoLinea;
use Modules\Tesoreria\PagoTerceros\PagoTercerosDetail;
use Modules\Tesoreria\PagoTerceros\PagoTercerosPdf;
use Modules\Tesoreria\PagoTerceros\PagoTercerosSearch;
use Modules\Tesoreria\PagoTerceros\PagoTercerosSpreadsheet;
use Modules\Tesoreria\PagoTerceros\PeriodoPagado;
use PHPUnit\Framework\TestCase;

final class PagoTercerosPrintTest extends TestCase
{
    public function test_the_pdf_fits_one_page_and_grows_with_its_documents(): void
    {
        $short = $this->pdf(3)->render();

        $this->assertSame(1, $short->getNumPages());
        $this->assertStringStartsWith('%PDF-', $short->Output('', 'S'));
        $this->assertGreaterThan(1, $this->pdf(80)->render()->getNumPages());
    }

    public function test_an_annulled_one_carries_the_watermark(): void
    {
        $this->assertGreaterThan(strlen($this->pdf(2)->render()->Output('', 'S')), strlen($this->pdf(2, 'N')->render()->Output('', 'S')));
    }

    public function test_the_sheet_leaves_the_annulled_ones_out_of_the_total(): void
    {
        $row = ['number' => 6, 'date' => '2026-04-10', 'from' => '2026-03-01', 'to' => '2026-03-31', 'third_party' => '0900', 'third_party_name' => 'DIAN', 'concept' => 'PAGO', 'account' => '111006', 'payment' => 'Cheque', 'document' => '0055', 'value' => 1000.5, 'status' => 'S', 'status_label' => 'Activo'];
        $sheet = (new PagoTercerosSpreadsheet(
            new Issuer('MUNICIPIO', '1'),
            (new PagoTercerosSearch(paid: 'R-13'))->label('R - 01 - RETEFUENTE'),
            [$row, [...$row, 'number' => 5, 'status' => 'N', 'status_label' => 'Anulado']],
            '25/12/2026 10:30',
        ))->build()->getActiveSheet();

        $this->assertSame(['6', '10/04/2026', '01/03/2026', '31/03/2026', '0900', 'DIAN', 'PAGO', 'Cheque', '111006', '0055', '1,000.50', 'Activo'], $sheet->rangeToArray('A7:L7', null, false, true)[0]);
        $this->assertSame(['TOTAL 1 PAGO', 1000.5], [$sheet->getCell('A9')->getValue(), (float) $sheet->getCell('K9')->getValue()]);
        $this->assertSame('1 pago anulado, fuera del total', $sheet->getCell('A10')->getValue());
    }

    public function test_the_filters_in_words(): void
    {
        $this->assertStringContainsString('RETEFUENTE', (new PagoTercerosSearch(paid: 'R-13'))->label('R - 01 - RETEFUENTE'));
        $this->assertStringContainsString('70', (new PagoTercerosSearch(document: 70))->label());
        $this->assertStringNotContainsString('111006', (new PagoTercerosSearch(number: 7, account: '111006'))->label());
    }

    private function pdf(int $lines, string $status = 'S'): PagoTercerosPdf
    {
        $concept = new ConceptoPago('R', '13', '01', 'RETENCION TURISMO', 'D');

        return new PagoTercerosPdf(
            new Issuer('Municipio', '1'),
            new PagoTercerosDetail(5, '2026-04-10', $status, 'PAGO', '900', 'DIAN', new PeriodoPagado('2026-03-01', '2026-03-31'), 'transferencia', '111006', '678-90', 'BANCOLOMBIA', 'TR-9', true, 1000.0 * $lines, array_map(static fn (int $number): PagoLinea => new PagoLinea($concept, OrigenPago::OrdenPago, $number, '', '01', '243601', 1000.0), range(1, $lines))),
            'mil PESOS M/CTE',
            null,
            'jdoe',
            '10.0.0.1',
            dirname(__DIR__, 5).'/assets/img/anulado.png',
        );
    }
}
