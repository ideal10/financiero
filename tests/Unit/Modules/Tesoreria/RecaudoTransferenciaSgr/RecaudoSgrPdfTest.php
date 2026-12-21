<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrDetail;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrPdf;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrPdfTest extends TestCase
{
    public function test_a_collection_fits_one_page(): void
    {
        $pdf = $this->pdf();

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_collection_without_discounts_or_budget_still_prints(): void
    {
        $this->assertSame(1, $this->pdf(empty: true)->render()->getNumPages());
    }

    public function test_an_annulled_collection_carries_the_watermark(): void
    {
        $watermark = [dirname(__DIR__, 5).'/assets/img/anulado.png'];

        $this->assertGreaterThan(
            strlen($this->pdf(watermarks: $watermark)->render()->Output('', 'S')),
            strlen($this->pdf('N', watermarks: $watermark)->render()->Output('', 'S')),
        );
    }

    /**
     * @param  list<string>  $watermarks
     */
    private function pdf(string $status = 'S', bool $empty = false, array $watermarks = []): RecaudoSgrPdf
    {
        $collection = new RecaudoSgrDetail(
            7,
            '2026-03-10',
            '2026',
            'DESCUENTOS MARZO',
            'D',
            '01',
            'ADMINISTRACION',
            '892',
            'DEPARTAMENTO DEL META',
            $status,
            ['number' => '45050', 'account' => '111005', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO'],
            [['code' => '1', 'name' => 'FONPET', 'value' => 1000.0]],
            $empty ? [] : [['code' => '13', 'name' => 'TURISMO', 'value' => 300.0]],
            $empty ? [] : [['account' => '1.2.3', 'name' => 'SGR', 'value' => 1000.0]],
        );

        return new RecaudoSgrPdf(new Issuer('Municipio', '1'), $collection, 'Mil Pesos', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
