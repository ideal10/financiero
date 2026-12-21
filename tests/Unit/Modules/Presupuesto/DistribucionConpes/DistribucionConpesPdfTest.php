<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use App\Pdf\Issuer;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesDetail;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesPdf;
use PHPUnit\Framework\TestCase;

final class DistribucionConpesPdfTest extends TestCase
{
    public function test_a_document_fits_one_page(): void
    {
        $pdf = $this->pdf()->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_an_annulled_document_carries_the_watermark(): void
    {
        $watermark = [dirname(__DIR__, 5).'/assets/img/anulado.png'];

        $this->assertGreaterThan(
            strlen($this->pdf(watermarks: $watermark)->render()->Output('', 'S')),
            strlen($this->pdf('N', $watermark)->render()->Output('', 'S')),
        );
    }

    /**
     * @param  list<string>  $watermarks
     */
    private function pdf(string $status = 'S', array $watermarks = []): DistribucionConpesPdf
    {
        $document = new DistribucionConpesDetail(7, '2026-03-10', '2026', 'DISTRIBUCION CONPES MARZO', $status, [
            ['movement' => 'A', 'movement_label' => 'Aumenta', 'income' => '50', 'income_name' => 'SGP EDUCACION CALIDAD', 'third_party' => '899999001', 'third_party_name' => 'MINISTERIO DE HACIENDA', 'cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'value' => 1000.0],
        ], [
            ['account' => '133704001', 'name' => 'SGP POR COBRAR', 'third_party' => '899999001', 'cost_center' => '01', 'detail' => 'CONPES 50 - S - SGP EDUCACION CALIDAD', 'debit' => 1000.0, 'credit' => 0.0],
            ['account' => '440818001', 'name' => 'SGP EDUCACION', 'third_party' => '899999001', 'cost_center' => '01', 'detail' => 'CONPES 50 - S - SGP EDUCACION CALIDAD', 'debit' => 0.0, 'credit' => 1000.0],
        ]);

        return new DistribucionConpesPdf(new Issuer('Municipio', '1'), $document, null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
