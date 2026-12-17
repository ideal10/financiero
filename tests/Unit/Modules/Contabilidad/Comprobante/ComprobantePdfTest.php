<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteExport;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobantePdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ComprobantePdfTest extends TestCase
{
    public function test_it_lays_out_a_long_voucher_on_several_pages(): void
    {
        $pdf = new ComprobantePdf(new Issuer('Municipio', '1'), VoucherExportFixture::export(extraLines: 60), 'Ana Pérez', null, 'ana', '10.0.0.1');

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_a_voucher_without_lines(): void
    {
        $pdf = new ComprobantePdf(new Issuer('', ''), new ComprobanteExport(new CabeceraComprobante('1', '16', '2024-01-01', '', '0'), '', []));

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
