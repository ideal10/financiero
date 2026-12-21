<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use App\Pdf\Issuer;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionPdf;
use PHPUnit\Framework\TestCase;

final class LiquidacionPdfTest extends TestCase
{
    public function test_a_short_settlement_fits_one_page(): void
    {
        $pdf = $this->pdf(3);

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

    public function test_the_row_maps_the_legacy_columns(): void
    {
        $settlement = LiquidacionDetail::fromRow($this->row());

        $this->assertSame('5556', $settlement->number);
        $this->assertSame('11/11/2026', $settlement->date);
        $this->assertSame('2026', $settlement->fiscalYear);
        $this->assertSame('ANA PEREZ', $settlement->thirdPartyName);
        $this->assertSame(53000.0, $settlement->total);
        $this->assertSame([['code' => '01', 'name' => 'ARRIENDOS', 'value' => 53000.0]], $settlement->lines);
    }

    public function test_payment_method_one_is_csf_and_anything_else_ssf(): void
    {
        $this->assertSame('CSF', LiquidacionDetail::fromRow($this->row())->paymentMethod);
        $this->assertSame('SSF', LiquidacionDetail::fromRow(['medio_pago' => '2'] + $this->row())->paymentMethod);
        $this->assertSame('SSF', LiquidacionDetail::fromRow(['medio_pago' => ''] + $this->row())->paymentMethod);
    }

    private function pdf(int $lines): LiquidacionPdf
    {
        $settlement = new LiquidacionDetail('2', '05/03/2026', '2026', 'S', 'ARRIENDO LOCAL', '900', 'ANA PEREZ', 'CSF', 1000.0 * $lines, array_fill(0, $lines, [
            'code' => '01', 'name' => 'ARRIENDOS', 'value' => 1000.0,
        ]));

        return new LiquidacionPdf(new Issuer('Municipio', '1'), $settlement, 'Liquidación de ingresos internos', null, 'jdoe', '10.0.0.1');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(): array
    {
        return [
            'id_recaudo' => 5556.0, 'fecha' => '2026-11-11', 'vigencia' => '2026', 'estado' => 'S', 'concepto' => 'ARRIENDO',
            'tercero' => '900', 'nombre_tercero' => 'ANA PEREZ', 'medio_pago' => '1', 'valortotal' => 53000.0,
            'det' => [['codigo_ingreso' => '01', 'nombre_ingreso' => 'ARRIENDOS', 'valor' => 53000.0]],
        ];
    }
}
