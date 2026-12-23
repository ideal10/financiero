<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\OtrosTributos\Liquidacion\CodigoBarras;
use Modules\Tesoreria\OtrosTributos\Liquidacion\FacturaCliente;
use Modules\Tesoreria\OtrosTributos\Liquidacion\FacturaPdf;
use Modules\Tesoreria\OtrosTributos\Liquidacion\Liquidacion;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionLine;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionPdf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionPdfTest extends TestCase
{
    public function test_the_barcode_is_the_one_ams_and_the_bank_read(): void
    {
        $barcode = CodigoBarras::of($this->settlement(1, '15700'), null);

        $this->assertSame('(8020)030015400000000000(3900)0000015700(96)20261105', $barcode->text);
        $fnc1 = chr(241);
        $this->assertSame("{$fnc1}8020030015400000000000{$fnc1}39000000015700{$fnc1}9620261105", $barcode->data);
        $this->assertStringStartsWith('(415)7709998(8020)', CodigoBarras::of($this->settlement(1, '15700'), ['identifier' => '415', 'code' => '7709998'])->text);
    }

    public function test_legacy_quirk_an_amount_with_cents_keeps_its_point_in_the_barcode(): void
    {
        $this->assertStringContainsString('(3900)00001000.5(96)', CodigoBarras::of($this->settlement(1, '1000.5'), null)->text);
    }

    #[DataProvider('lineCounts')]
    public function test_both_documents_render_whatever_the_number_of_lines(int $lines, bool $fitsOnePage): void
    {
        $settlement = $this->settlement($lines, '1000');
        $issuer = new Issuer('Municipio', '1');
        $settlementPdf = new LiquidacionPdf($issuer, $settlement, CodigoBarras::of($settlement, null), null, 'JANE DOE', 'jdoe', '10.0.0.1');
        $invoice = new FacturaPdf($issuer, $settlement, new FacturaCliente('900-1', 'CALLE 1', '601', 'CUBARRAL', ''), 'MIL PESOS M/CTE', null, 'JANE DOE', 'jdoe', '10.0.0.1');

        foreach ([$settlementPdf, $invoice] as $pdf) {
            $pdf->render();
            $this->assertSame($fitsOnePage, $pdf->getNumPages() === 1);
            $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
        }
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function lineCounts(): array
    {
        return ['pocas' => [3, true], 'muchas' => [60, false]];
    }

    public function test_only_the_vat_income_counts_as_tax(): void
    {
        $this->assertTrue(FacturaPdf::isTax(new LiquidacionLine('P08', 'GRAVADO', '1')));
        $this->assertTrue(FacturaPdf::isTax(new LiquidacionLine('20', 'Iva arriendos', '1')));
        // La página vieja tomaba por IVA cualquier nombre con esas letras.
        $this->assertFalse(FacturaPdf::isTax(new LiquidacionLine('21', 'CULTIVABLES', '1')));
    }

    private function settlement(int $lines, string $total): Liquidacion
    {
        return Liquidacion::fromRow([
            'id_recaudo' => 15400.0, 'fecha' => '2026-11-05', 'vigencia' => '2026', 'concepto' => 'ARRIENDO', 'tercero' => '900', 'nombre' => 'ANA PEREZ',
            'total' => $total, 'estado' => 'S', 'recibo' => null, 'factura' => '', 'fecha_reversion' => null, 'concepto_reversion' => null,
        ], array_fill(0, $lines, new LiquidacionLine('01', 'ARRIENDOS', '1000')), []);
    }
}
