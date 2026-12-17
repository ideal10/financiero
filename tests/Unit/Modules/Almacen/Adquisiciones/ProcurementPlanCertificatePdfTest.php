<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Budget\Signatory;
use Modules\Almacen\Adquisiciones\ProcurementPlanCertificatePdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ProcurementPlanCertificatePdfTest extends TestCase
{
    public function test_it_lays_out_a_certificate_with_many_products(): void
    {
        $products = array_fill(0, 40, ['code' => '44121700', 'name' => 'Instrumentos de escritura, bolígrafos y lápices para las dependencias de la administración municipal', 'entersWarehouse' => true]);
        $pdf = new ProcurementPlanCertificatePdf(new Issuer('Municipio', '1'), ProcurementPlanCertificateTest::certificate('S', $products), null, 'jdoe', '10.0.0.1', 'Carlos Vega');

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
        $pdf = new ProcurementPlanCertificatePdf(new Issuer('Municipio', '1'), ProcurementPlanCertificateTest::certificate(), signatories: $signatories);
        $pdf->setCompression(false);

        $pdf->render();
        $this->assertSame(1, $pdf->getNumPages());
        $output = $pdf->Output('', 'S');

        foreach ($signatories as $signatory) {
            $this->assertStringContainsString($signatory->name, $output);
            $this->assertStringContainsString($signatory->position, $output);
        }
    }

    public function test_it_renders_a_voided_certificate_without_products(): void
    {
        $pdf = new ProcurementPlanCertificatePdf(new Issuer('', ''), ProcurementPlanCertificateTest::certificate('N'), '/nonexistent/logo.jpg', voidedStamp: dirname(__DIR__, 5).'/assets/img/anulado.png');

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }
}
