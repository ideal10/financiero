<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionDetail;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionPdf;
use PHPUnit\Framework\TestCase;

final class IdentificacionPdfTest extends TestCase
{
    public function test_an_identification_fits_one_page(): void
    {
        $pdf = $this->pdf(3);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_every_line_is_printed_not_only_the_first_ten(): void
    {
        $pdf = $this->pdf(80);

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    public function test_an_identification_that_is_not_active_still_prints_without_its_watermark_file(): void
    {
        $pdf = $this->pdf(2, 'N', ['assets/img/does-not-exist.png']);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
    }

    public function test_an_annulled_identification_carries_the_watermark(): void
    {
        $active = $this->pdf(2, 'S', [dirname(__DIR__, 6).'/assets/img/anulado.png']);
        $annulled = $this->pdf(2, 'N', [dirname(__DIR__, 6).'/assets/img/anulado.png']);

        $this->assertGreaterThan(strlen($active->render()->Output('', 'S')), strlen($annulled->render()->Output('', 'S')));
    }

    public function test_the_voucher_is_printed_in_the_same_page(): void
    {
        $entries = [
            ['account' => '240', 'name' => 'RECAUDOS POR CLASIFICAR', 'detail' => 'Ingreso por Identificar', 'debit' => 2000.0, 'credit' => 0.0],
            ['account' => '111005', 'name' => 'CUENTA CORRIENTE', 'detail' => 'Ingreso por Identificar', 'debit' => 0.0, 'credit' => 2000.0],
        ];
        $pdf = $this->pdf(2, entries: $entries)->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertGreaterThan(strlen($this->pdf(2)->render()->Output('', 'S')), strlen($pdf->Output('', 'S')));
    }

    /**
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $entries
     * @param  list<string>  $watermarks
     */
    private function pdf(int $lines, string $status = 'S', array $watermarks = [], array $entries = []): IdentificacionPdf
    {
        $detail = new IdentificacionDetail(
            '5',
            '6',
            '2026-03-10',
            '2026',
            $status,
            'APORTES MARZO',
            '900',
            'ANA PEREZ',
            '01',
            'ADMINISTRACION',
            '123-45',
            'CUENTA CORRIENTE AGRARIO',
            '111005',
            array_fill(0, $lines, ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000']),
            $entries,
        );

        return new IdentificacionPdf(new Issuer('Municipio', '1'), $detail, 'mil pesos M/CTE', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
