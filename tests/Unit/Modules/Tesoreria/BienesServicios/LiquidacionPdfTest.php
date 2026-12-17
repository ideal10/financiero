<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use Modules\Tesoreria\BienesServicios\LiquidacionDetail;
use Modules\Tesoreria\BienesServicios\LiquidacionPdf;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use PHPUnit\Framework\TestCase;

final class LiquidacionPdfTest extends TestCase
{
    public function test_a_short_settlement_fits_one_page(): void
    {
        $pdf = $this->pdf(2, [new RetencionLiquidacion('06', 'ESTAMPILLAS', '2.00', 20.0)]);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_many_lines_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf(60);

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    public function test_the_screen_withholdings_replace_the_saved_ones(): void
    {
        $settlement = $this->settlement(1, [new RetencionLiquidacion('06', 'ESTAMPILLAS', '2.00', 20.0)]);

        $this->assertSame([], $settlement->withWithholdings([])->withholdings);
        $this->assertSame(1190.0, $settlement->withWithholdings([])->total());
    }

    /**
     * @param  list<RetencionLiquidacion>  $withholdings
     */
    private function pdf(int $lines, array $withholdings = []): LiquidacionPdf
    {
        return new LiquidacionPdf(new Issuer('Municipio', '1'), $this->settlement($lines, $withholdings), 'mil ciento noventa Pesos', null, 'jdoe', '10.0.0.1');
    }

    /**
     * @param  list<RetencionLiquidacion>  $withholdings
     */
    private function settlement(int $lines, array $withholdings = []): LiquidacionDetail
    {
        return new LiquidacionDetail('2', '2026-03-05', '2026', true, 'VENTA SOFTWARE', '900', 'ANA PEREZ', 'S', array_fill(0, $lines, [
            'income_code' => '01', 'income_name' => 'SOFTWARE', 'cost_center' => '01 - SOFTWARE', 'source' => '1.2.1', 'value' => 1000.0, 'vat' => 190.0, 'total' => 1190.0,
        ]), $withholdings);
    }
}
