<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use App\Pdf\Issuer;
use Modules\Tesoreria\OrdenPago\PaymentOrderList;
use Modules\Tesoreria\OrdenPago\PaymentOrderListPdf;
use PHPUnit\Framework\TestCase;

final class PaymentOrderListPdfTest extends TestCase
{
    public function test_it_lays_out_the_list_on_landscape_pages(): void
    {
        $rows = array_fill(0, 60, ['id_orden' => '14478', 'vigencia' => '2026', 'id_rp' => '812', 'nombre' => 'NURY ROMERO', 'conceptorden' => 'Tercer pago CPS 165', 'valorrp' => 1000, 'fecha' => '11/11/2026', 'estado' => 'S']);
        $pdf = (new PaymentOrderListPdf(new Issuer('Municipio', '1'), PaymentOrderList::fromScreen($rows), '05/12/2026', null, 'jdoe', '10.0.0.1', '05/12/2026 10:30'))->build();

        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_list(): void
    {
        $pdf = (new PaymentOrderListPdf(new Issuer('', ''), new PaymentOrderList([]), '', '/nonexistent/logo.jpg'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
