<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use PHPUnit\Framework\TestCase;

final class ListingPdfTest extends TestCase
{
    public function test_it_lays_out_groups_rows_and_subtotals_on_landscape_pages(): void
    {
        $rows = [];
        foreach (range(1, 4) as $account) {
            $rows[] = ['cells' => ["Cuenta {$account}"], 'kind' => 'group'];
            $rows[] = ['cells' => ['', '', "Mayor {$account}", '$0.00'], 'kind' => 'bold'];
            foreach (range(1, 20) as $line) {
                $rows[] = ['15/03/2026', "CE {$line}", 'Pago a proveedores con un detalle largo que ocupa más de una línea en la tabla', '$1,000.00'];
            }
            $rows[] = ['cells' => ['', '', 'Total cuenta', '$20,000.00'], 'kind' => 'subtotal'];
        }
        $pdf = new ListingPdf(
            new Issuer('Municipio', '1'),
            'Auxiliar por cuenta',
            ['Desde' => '01/01/2026', 'Hasta' => '31/03/2026'],
            [
                ['label' => 'Fecha', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Comprobante', 'width' => 25.0],
                ['label' => 'Detalle'],
                ['label' => 'Valor', 'width' => 30.0, 'align' => 'R'],
            ],
            $rows,
            ['label' => 'TOTAL', 'values' => ['$80,000.00']],
            [['label' => 'Cuentas', 'value' => '1 - 4']],
            printedBy: 'jdoe',
            printedAt: '12/12/2026 10:00',
        );

        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_listing(): void
    {
        $pdf = new ListingPdf(new Issuer('', ''), 'Listado', [], [['label' => 'Detalle']], [], logoPath: '/nonexistent/logo.jpg');

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_the_blank_signature_does_not_split_from_a_short_listing(): void
    {
        $pdf = new ListingPdf(new Issuer('', ''), 'Listado', [], [['label' => 'Detalle']], [['Una fila']], blankSignature: 'ELABORÓ');

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
    }
}
