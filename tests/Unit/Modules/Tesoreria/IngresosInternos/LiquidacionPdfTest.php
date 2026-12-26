<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Tesoreria\IngresosInternos\Liquidacion;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionLine;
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

    public function test_a_stored_settlement_maps_to_what_the_pdf_prints(): void
    {
        $settlement = $this->stored('1');

        $this->assertSame(['5556', '11/11/2026', '2026', 'ANA PEREZ', 'CSF', 53000.0], [$settlement->number, $settlement->date, $settlement->fiscalYear, $settlement->thirdPartyName, $settlement->paymentMethod, $settlement->total]);
        $this->assertSame([['code' => '01', 'name' => 'ARRIENDOS', 'value' => 53000.0]], $settlement->lines);
    }

    public function test_payment_method_one_is_csf_and_anything_else_ssf(): void
    {
        $this->assertSame('SSF', $this->stored('2')->paymentMethod);
        $this->assertSame('SSF', $this->stored('')->paymentMethod);
    }

    public function test_the_signers_replace_the_box_to_stamp(): void
    {
        $this->assertSame(['RECIBIDO Y SELLO'], $this->bands($this->pdf(2)));
        $this->assertSame(['FIRMA', 'FIRMA', 'FIRMA'], $this->bands($this->pdf(2, array_fill(0, 3, new Signatory('ANA', 'TESORERA')))));
        // Muchas líneas y dos filas de firmas: la firma no queda sola ni se sale de la hoja.
        $this->assertGreaterThan(1, $this->pdf(60, array_fill(0, 4, new Signatory('ANA', 'TESORERA')))->render()->getNumPages());
    }

    /** @return list<string> */
    private function bands(LiquidacionPdf $pdf): array
    {
        $pdf->setCompression(false);
        preg_match_all('/RECIBIDO Y SELLO|FIRMA/', str_replace("\0", '', $pdf->render()->Output('', 'S')), $found);

        return $found[0];
    }

    private function stored(string $paymentMedium): LiquidacionDetail
    {
        return Liquidacion::fromRow([
            'id_recaudo' => 5556.0, 'fecha' => '2026-11-11', 'vigencia' => '2026', 'estado' => 'S', 'concepto' => 'ARRIENDO',
            'tercero' => '900', 'nombre' => 'ANA PEREZ', 'medio_pago' => $paymentMedium, 'total' => '53000', 'recaudo' => null,
        ], [new LiquidacionLine('01', 'ARRIENDOS', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'RECURSOS PROPIOS', '53000')], [])->toPdfDetail();
    }

    /** @param list<Signatory> $signatories */
    private function pdf(int $lines, array $signatories = []): LiquidacionPdf
    {
        $settlement = new LiquidacionDetail('2', '05/03/2026', '2026', 'S', 'ARRIENDO LOCAL', '900', 'ANA PEREZ', 'CSF', 1000.0 * $lines, array_fill(0, $lines, [
            'code' => '01', 'name' => 'ARRIENDOS', 'value' => 1000.0,
        ]));

        return new LiquidacionPdf(new Issuer('Municipio', '1'), $settlement, 'Liquidación de ingresos internos', null, 'jdoe', '10.0.0.1', signatories: $signatories);
    }
}
