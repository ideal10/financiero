<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionDetail;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionPdf;
use PHPUnit\Framework\TestCase;

final class CollectionPdfTest extends TestCase
{
    public function test_a_collection_fits_one_page(): void
    {
        $pdf = $this->pdf(3);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_every_line_is_printed_not_only_the_first_ten(): void
    {
        $pdf = $this->pdf(80);

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    public function test_a_collection_that_is_not_active_still_prints_without_its_watermark_file(): void
    {
        $pdf = $this->pdf(2, 'N', ['assets/img/does-not-exist.png']);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
    }

    public function test_an_annulled_collection_carries_the_watermark(): void
    {
        $active = $this->pdf(2, 'S', [dirname(__DIR__, 5).'/assets/img/anulado.png']);
        $annulled = $this->pdf(2, 'N', [dirname(__DIR__, 5).'/assets/img/anulado.png']);

        $this->assertGreaterThan(strlen($active->render()->Output('', 'S')), strlen($annulled->render()->Output('', 'S')));
    }

    /**
     * @param  list<string>  $watermarks
     */
    private function pdf(int $lines, string $status = 'S', array $watermarks = []): CollectionPdf
    {
        $detail = new CollectionDetail(
            '5',
            '2026-03-10',
            '2026',
            $status,
            'APORTES MARZO',
            '900',
            'ANA PEREZ',
            '01',
            'ADMINISTRACION',
            '123-45',
            'CUENTA CORRIENTE AGRARIO',
            '111005',
            array_fill(0, $lines, ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000']),
            'pending',
            '',
        );

        return new CollectionPdf(new Issuer('Municipio', '1'), $detail, 'mil pesos M/CTE', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
