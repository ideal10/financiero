<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\BalancePruebaCriteria;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosEntry;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosPdf;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class BalancePruebaTercerosPdfTest extends TestCase
{
    public function test_it_lays_out_the_accounts_and_their_third_parties_on_landscape_pages(): void
    {
        $lines = [];
        $thirdParties = [];
        foreach (range(1, 30) as $index) {
            $code = '1110050'.str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $lines[] = new BalancePruebaLine($code, 'BANCO '.$index, 100.0, 50.0, 20.0, 130.0, true);
            $thirdParties[$code] = [
                new BalancePruebaTercerosEntry('1001', 'ANA PEREZ', 30.0, 20.0),
                new BalancePruebaTercerosEntry('2002', 'EMPRESA SAS', 20.0, 0.0),
            ];
        }
        $result = new BalancePruebaTercerosResult(new BalancePruebaResult($lines, 9, 3000.0, 1500.0, 600.0, 3900.0), $thirdParties);

        $pdf = (new BalancePruebaTercerosPdf(new Issuer('Municipio', '1'), $result, new BalancePruebaCriteria(5, '2026-01-01', '2026-03-31', '1', '2', ['01']), null, 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_report(): void
    {
        $result = new BalancePruebaTercerosResult(new BalancePruebaResult([], 9, 0.0, 0.0, 0.0, 0.0), []);
        $pdf = (new BalancePruebaTercerosPdf(new Issuer('', ''), $result, new BalancePruebaCriteria(5, '2026-01-01', '2026-03-31')))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
