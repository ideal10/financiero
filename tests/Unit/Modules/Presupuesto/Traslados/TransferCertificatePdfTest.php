<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Traslados;

use App\Pdf\Signatory;
use Modules\Presupuesto\Traslados\TransferCertificate;
use Modules\Presupuesto\Traslados\TransferCertificateLine;
use Modules\Presupuesto\Traslados\TransferCertificatePdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class TransferCertificatePdfTest extends TestCase
{
    public function test_it_renders_a_one_page_certificate(): void
    {
        $pdf = $this->pdf($this->certificate(3, 2));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_tables_and_many_signatures_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->certificate(40, 7));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_without_lines_signatures_logo_or_contact_details(): void
    {
        $certificate = new TransferCertificate('', '', '', '', '', 0.0, '', []);
        $pdf = new TransferCertificatePdf(new Issuer('', ''), $certificate, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(TransferCertificate $certificate): TransferCertificatePdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new TransferCertificatePdf($issuer, $certificate);
    }

    private function certificate(int $lineCount, int $signatoryCount): TransferCertificate
    {
        $lines = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $credited = $index % 2 === 0;
            $lines[] = new TransferCertificateLine(
                'Inversión',
                '1 - Alcaldía municipal',
                'CSF',
                '1 - Vigencia actual',
                '2024500010012 - Mejoramiento de vías terciarias del municipio',
                '2402041 - Vía terciaria mejorada',
                '2.3.2.02.02.009 - Servicios para la comunidad, sociales y personales',
                '1.2.1.0.00 - Ingresos corrientes de libre destinación',
                $credited ? 1500000.0 : 0.0,
                $credited ? 0.0 : 1500000.0,
            );
        }

        $signatories = [];
        for ($index = 0; $index < $signatoryCount; $index++) {
            $signatories[] = new Signatory("Firmante {$index}", 'Secretario de Hacienda');
        }

        return new TransferCertificate(
            '120',
            str_repeat('Por medio del cual se realiza un traslado en el presupuesto de gastos. ', 3),
            '02/12/2026',
            '2026',
            'ACTIVO',
            30561967.0,
            'treinta millones quinientos sesenta y un mil novecientos sesenta y siete pesos',
            $lines,
            $signatories,
        );
    }
}
