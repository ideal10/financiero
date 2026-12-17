<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroCriteria;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroLine;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroPdf;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaTerceroPdfTest extends TestCase
{
    public function test_it_lays_out_the_accounts_on_landscape_pages(): void
    {
        $lines = [];
        foreach (range(1, 6) as $account) {
            foreach (range(1, 15) as $thirdParty) {
                $lines[] = new AuxiliarCuentaTerceroLine("11100500{$account}", 'BANCO', (string) (1000 + $thirdParty), 'ANA PEREZ', 100.0, 10.0, 5.0, 105.0);
            }
        }
        $report = new AuxiliarCuentaTerceroResult($lines, 9000.0, 900.0, 450.0, 9450.0);
        $criteria = new AuxiliarCuentaTerceroCriteria('111005001', '111005006', '2026-03-01', '2026-03-31');

        $pdf = (new AuxiliarCuentaTerceroPdf(new Issuer('Municipio', '1'), $criteria, $report, null, 'jdoe', '10.0.0.1', '12/12/2026 10:00'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_report(): void
    {
        $criteria = new AuxiliarCuentaTerceroCriteria('', '', '2026-03-01', '2026-03-31', '1001', '01', true);

        $pdf = (new AuxiliarCuentaTerceroPdf(new Issuer('', ''), $criteria, new AuxiliarCuentaTerceroResult([], 0.0, 0.0, 0.0, 0.0)))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
