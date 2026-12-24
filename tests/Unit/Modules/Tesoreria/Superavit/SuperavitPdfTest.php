<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use App\Pdf\Issuer;
use Modules\Tesoreria\Superavit\SuperavitDetail;
use Modules\Tesoreria\Superavit\SuperavitPdf;
use PHPUnit\Framework\TestCase;

final class SuperavitPdfTest extends TestCase
{
    public function test_a_surplus_fits_one_page(): void
    {
        $pdf = $this->pdf();

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_surplus_without_lines_still_prints(): void
    {
        $this->assertSame(1, $this->pdf(lines: 0)->render()->getNumPages());
    }

    public function test_an_annulled_surplus_carries_the_watermark(): void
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
    private function pdf(string $status = 'S', int $lines = 2, array $watermarks = []): SuperavitPdf
    {
        $surplus = new SuperavitDetail(7, '2026-03-10', '2026', 5, 'Acuerdo 3 de 2026', 'ADICION DEL SUPERAVIT', '2026-02-01', 'Recaudo', 680.0, $status, array_slice([
            ['id' => 1, 'account' => '1.1.01', 'source' => '1.2.1', 'section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'classifier' => '', 'surplus_classifier' => 'C1', 'value' => 600.0],
            ['id' => 2, 'account' => '1.1.02', 'source' => '1.2.3', 'section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'classifier' => '', 'surplus_classifier' => '', 'value' => 80.0],
        ], 0, $lines));

        return new SuperavitPdf(new Issuer('Municipio', '1'), $surplus, 'Jane Doe', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
