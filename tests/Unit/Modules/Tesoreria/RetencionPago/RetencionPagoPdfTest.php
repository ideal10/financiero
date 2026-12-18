<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use App\Pdf\Issuer;
use Modules\Tesoreria\RetencionPago\RetencionPagoDetail;
use Modules\Tesoreria\RetencionPago\RetencionPagoPdf;
use PHPUnit\Framework\TestCase;

final class RetencionPagoPdfTest extends TestCase
{
    public function test_a_withholding_fits_one_page(): void
    {
        $pdf = $this->pdf(2)->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_one_without_lines_still_prints(): void
    {
        $this->assertSame(1, $this->pdf(0)->render()->getNumPages());
    }

    private function pdf(int $lines): RetencionPagoPdf
    {
        $named = fn (string $code, string $name): array => ['code' => $code, 'name' => $name];
        $line = [
            'id' => 1,
            'causation' => ['code' => '10', 'name' => 'CAUSA', 'type' => 'RE'],
            'income' => ['code' => '20', 'name' => 'INGRESO', 'type' => 'RI'],
            'sgr' => ['code' => '', 'name' => '', 'type' => ''],
            'account' => $named('1.1.01', 'IMPUESTO A'),
            'classifier' => '1',
            'classifier_account' => $named('C-1', 'ENTIDAD'),
            'source' => $named('', ''),
            'section' => $named('16', 'ALCALDIA'),
            'destination' => 'N',
            'destination_label' => 'Nacional',
            'percentage' => 50.0,
            'stored' => ['causation' => '10', 'income' => '20', 'sgr' => '-1', 'account' => '1.1.01', 'classifier_account' => 'C-1', 'source' => '9.9', 'section' => '16'],
        ];

        return new RetencionPagoPdf(
            new Issuer('Municipio', '1'),
            new RetencionPagoDetail(7, '5', 'RETEFUENTE', 'C', 'S', 2.5, false, true, false, 'M', 'N', array_fill(0, $lines, $line)),
            'jdoe',
        );
    }
}
