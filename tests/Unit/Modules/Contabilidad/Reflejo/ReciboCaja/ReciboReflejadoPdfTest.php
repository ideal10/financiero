<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoLine;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoPdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ReciboReflejadoPdfTest extends TestCase
{
    public function test_a_receipt_fits_one_page(): void
    {
        $pdf = $this->pdf(3);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_long_detail_flows_onto_more_pages(): void
    {
        $pdf = $this->pdf(90);

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    public function test_property_tax_bank_and_bridge_receipts_render(): void
    {
        $lines = [new ReciboReflejadoLine('01', 'Predial', 900.0)];
        foreach ([
            ReciboReflejadoTest::receipt(collectionType: '1', propertyTaxKind: '1', mode: 'banco', lines: $lines),
            ReciboReflejadoTest::receipt(collectionType: '1', hasSettlementPayments: true, lines: $lines),
            ReciboReflejadoTest::receipt(collectionType: '2', isVoucherActive: false, lines: $lines),
        ] as $receipt) {
            $pdf = new ReciboReflejadoPdf(new Issuer('Municipio', '1'), $receipt, 'novecientos PESOS M/CTE', null, '', '', [dirname(__DIR__, 6).'/assets/img/anulado.png']);

            $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
        }
    }

    private function pdf(int $lines): ReciboReflejadoPdf
    {
        $receipt = ReciboReflejadoTest::receipt(lines: array_fill(0, $lines, new ReciboReflejadoLine('07', 'Arriendos', 1000.0)));

        return new ReciboReflejadoPdf(new Issuer('Municipio', '1'), $receipt, 'mil PESOS M/CTE', null, 'jdoe', '10.0.0.1');
    }
}
