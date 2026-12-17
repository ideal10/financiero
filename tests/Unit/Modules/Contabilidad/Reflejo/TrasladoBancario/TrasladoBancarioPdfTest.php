<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\TrasladoBancario;

use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancario;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioLine;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioPdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class TrasladoBancarioPdfTest extends TestCase
{
    public function test_a_transfer_fits_one_page(): void
    {
        $pdf = $this->pdf(3);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_many_lines_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf(80);

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    public function test_an_annulled_transfer_renders_with_its_watermark(): void
    {
        $pdf = $this->pdf(1, status: 'N', watermarks: [dirname(__DIR__, 6).'/assets/img/anulado.png']);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    /**
     * @param  list<string>  $watermarks
     */
    private function pdf(int $lines, string $status = 'S', array $watermarks = []): TrasladoBancarioPdf
    {
        $line = new TrasladoBancarioLine(
            'EXT',
            '02',
            'Hospital',
            '77',
            '01',
            'Central',
            '123',
            '111005',
            '900',
            'Banco Agrario',
            '01',
            'Central',
            '456',
            '111006',
            '901',
            'Bancolombia',
            1500.0,
            '111099',
            '310501',
            '310502',
        );
        $transfer = new TrasladoBancario(77, '2026-03-10', 'Traslado de fondos', $status, '01', 'Municipio', '01', '242590', array_fill(0, $lines, $line));

        return new TrasladoBancarioPdf(new Issuer('Municipio', '1'), $transfer, 'mil quinientos Pesos', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
