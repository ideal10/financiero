<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use App\Pdf\Issuer;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionDetail;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionPdf;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionPdfTest extends TestCase
{
    public function test_a_refund_fits_one_page(): void
    {
        $pdf = $this->pdf();

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_refund_without_voucher_lines_still_prints(): void
    {
        $pdf = $this->pdf(entries: 0);

        $this->assertSame(1, $pdf->render()->getNumPages());
    }

    public function test_an_annulled_refund_carries_the_watermark(): void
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
    private function pdf(string $status = 'S', int $entries = 2, array $watermarks = []): DevolucionComisionPdf
    {
        $refund = new DevolucionComisionDetail(
            7,
            '2026-03-10',
            '10',
            'VIATICOS COMISION BOGOTA',
            '900',
            'ANA PEREZ',
            900.0,
            250.0,
            '123-45',
            'BANCO AGRARIO',
            'Reintegro',
            $status,
            array_slice([
                ['account' => '111005', 'name' => 'CUENTA CORRIENTE', 'detail' => 'Devolucion de comision', 'debit' => 250.0, 'credit' => 0.0],
                ['account' => '5101', 'name' => 'VIATICOS', 'detail' => 'Devolucion de comision', 'debit' => 0.0, 'credit' => 250.0],
            ], 0, $entries),
        );

        return new DevolucionComisionPdf(new Issuer('Municipio', '1'), $refund, 'jdoe', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
