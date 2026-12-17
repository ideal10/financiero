<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use Modules\Tesoreria\BienesServicios\IngresoDetail;
use Modules\Tesoreria\BienesServicios\IngresoPdf;
use PHPUnit\Framework\TestCase;

final class IngresoPdfTest extends TestCase
{
    public function test_a_receipt_fits_one_page(): void
    {
        $pdf = $this->pdf(2);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_many_withholdings_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf(80);

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    private function pdf(int $withholdings): IngresoPdf
    {
        $receipt = new IngresoDetail(
            '5',
            '2026-03-10',
            '2026',
            '111005',
            '123-45',
            'BANCO AGRARIO Corriente 123-45',
            '8',
            'VENTA',
            'VENTA SOFTWARE',
            1190.0,
            '900',
            'ANA PEREZ',
            20.0,
            190.0,
            1360.0,
            'S',
            [['code' => '01', 'name' => 'SOFTWARE', 'percentage' => '0', 'value' => 1190.0, 'cost_center' => '01', 'source' => '1.2.1']],
            array_fill(0, $withholdings, ['code' => '06', 'name' => 'ESTAMPILLAS', 'percentage' => '2.00', 'value' => 20.0, 'cost_center' => '01', 'source' => '1.2.1']),
            [],
        );

        return new IngresoPdf(new Issuer('Municipio', '1'), $receipt, 'mil trescientos sesenta PESOS M/CTE', null, 'jdoe', '10.0.0.1');
    }
}
