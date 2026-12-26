<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Pdf\Signatory;
use Modules\Almacen\Adquisiciones\CertificadoPaaPdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class CertificadoPaaPdfTest extends TestCase
{
    public function test_it_lays_out_a_certificate_with_many_products(): void
    {
        $products = array_fill(0, 40, ['code' => '44121700', 'name' => 'Instrumentos de escritura, bolígrafos y lápices para las dependencias de la administración municipal', 'entersWarehouse' => true]);
        $pdf = new CertificadoPaaPdf(new Issuer('Municipio', '1'), CertificadoPaaTest::certificate('S', $products), null, 'jdoe', '10.0.0.1', 'Carlos Vega');

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_prints_a_card_for_every_signer(): void
    {
        $signatories = [
            new Signatory('JOSE RICARDO MORALES', 'ALMACENISTA MUNICIPAL'),
            new Signatory('DIANA DUQUE', 'SECRETARIA DE GOBIERNO'),
            new Signatory('CARLOS VEGA', 'ALCALDE MUNICIPAL'),
        ];
        $pdf = new CertificadoPaaPdf(new Issuer('Municipio', '1'), CertificadoPaaTest::certificate(), signatories: $signatories);
        $pdf->setCompression(false);

        $pdf->render();
        $this->assertSame(1, $pdf->getNumPages());
        $output = $pdf->Output('', 'S');

        foreach ($signatories as $signatory) {
            $this->assertStringContainsString($signatory->name, $output);
            $this->assertStringContainsString($signatory->position, $output);
        }
    }

    public function test_it_prints_every_data_of_the_plan_entry(): void
    {
        $pdf = new CertificadoPaaPdf(new Issuer('Municipio', '1'), CertificadoPaaTest::certificate());
        $pdf->setCompression(false);

        $output = $pdf->render()->Output('', 'S');

        foreach (['08/01/2026', '01/03/2026 \(MARZO\)', '$40,000,000.00', '$32,469,333.00', '$1,500,000.50', '80111600, 44121700', 'Recursos propios', 'Certificado inicial'] as $text) {
            $this->assertStringContainsString($text, $output);
        }
    }

    public function test_it_renders_a_voided_certificate_without_products(): void
    {
        $pdf = new CertificadoPaaPdf(new Issuer('', ''), CertificadoPaaTest::certificate('N'), '/nonexistent/logo.jpg', voidedStamp: dirname(__DIR__, 5).'/assets/img/anulado.png');

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }
}
