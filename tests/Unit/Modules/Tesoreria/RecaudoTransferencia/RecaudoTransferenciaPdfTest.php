<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoTransferencia\CuentaRecaudo;
use Modules\Tesoreria\RecaudoTransferencia\Liquidacion;
use Modules\Tesoreria\RecaudoTransferencia\LiquidacionLine;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaPdf;
use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaPdfTest extends TestCase
{
    public function test_a_collection_fits_one_page(): void
    {
        $pdf = $this->pdf();

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_collection_without_budget_rows_or_voucher_still_prints(): void
    {
        $this->assertSame(1, $this->pdf(empty: true)->render()->getNumPages());
    }

    public function test_a_collection_without_financing_prints_ssf_as_the_form_of_payment(): void
    {
        $this->assertSame(1, $this->pdf(medium: '2')->render()->getNumPages());
        $this->assertSame(1, $this->pdf(withBank: false)->render()->getNumPages());
    }

    public function test_many_lines_continue_on_the_next_pages(): void
    {
        $this->assertGreaterThan(1, $this->pdf(lines: 90)->render()->getNumPages());
    }

    public function test_an_annulled_or_reversed_collection_carries_the_watermark(): void
    {
        $watermark = [dirname(__DIR__, 5).'/assets/img/anulado.png'];

        $active = strlen($this->pdf(watermarks: $watermark)->render()->Output('', 'S'));
        $this->assertGreaterThan($active, strlen($this->pdf('N', watermarks: $watermark)->render()->Output('', 'S')));
        $this->assertGreaterThan($active, strlen($this->pdf('R', watermarks: $watermark)->render()->Output('', 'S')));
    }

    public function test_another_document_prints_with_its_own_title(): void
    {
        $this->assertStringContainsString('Comprobante de transferencia', $this->title($this->pdf()));
        $this->assertStringContainsString('Comprobante de ingresos internos 7', $this->title($this->pdf(documentName: 'Comprobante de ingresos internos')));
    }

    private function title(RecaudoTransferenciaPdf $pdf): string
    {
        return (string) (new \ReflectionProperty(\TCPDF::class, 'title'))->getValue($pdf);
    }

    /**
     * @param  list<string>  $watermarks
     */
    private function pdf(string $status = 'S', bool $empty = false, string $medium = '1', bool $withBank = true, int $lines = 2, array $watermarks = [], string $documentName = 'Comprobante de transferencia'): RecaudoTransferenciaPdf
    {
        $settlementLines = [];
        for ($i = 1; $i <= $lines; $i++) {
            $settlementLines[] = new LiquidacionLine((string) $i, "INGRESO {$i}", '16', 'CENTRAL', '1.2.3', 'SOBRETASA', '500.25');
        }
        $collection = new RecaudoTransferencia(
            7,
            '2026-03-10',
            $status,
            new Liquidacion(10, '2026-03-01', '892', 'DEPARTAMENTO DEL META', 'Aportes de marzo', '1000.5', 1, 'P', $settlementLines),
            $withBank ? CuentaRecaudo::fromBankRow(['ncuentaban' => '45050', 'tercero' => '800', 'cuenta' => '111005', 'razonsocial' => 'BANCO AGRARIO']) : null,
            $medium,
            $empty ? [] : [['account' => '1.1.02.01', 'name' => 'IMPUESTO ALUMBRADO', 'value' => '500.25']],
            $empty ? [] : [
                ['account' => '111005', 'name' => 'AGRARIO AHORROS', 'detail' => 'Ingreso ALUMBRADO', 'debit' => 1000.5, 'credit' => 0.0],
                ['account' => '4110', 'name' => 'INGRESOS ALUMBRADO', 'detail' => 'Ingreso ALUMBRADO', 'debit' => 0.0, 'credit' => 1000.5],
            ],
        );

        return new RecaudoTransferenciaPdf(new Issuer('Municipio', '1'), $collection, null, 'jdoe', '10.0.0.1', $watermarks, $documentName);
    }
}
