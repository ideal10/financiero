<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\TrialBalanceCriteria;
use Modules\Contabilidad\BalancePrueba\TrialBalanceLine;
use Modules\Contabilidad\BalancePrueba\TrialBalanceResult;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyEntry;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyPdf;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class TrialBalanceByThirdPartyPdfTest extends TestCase
{
    public function test_it_lays_out_the_accounts_and_their_third_parties_on_landscape_pages(): void
    {
        $lines = [];
        $thirdParties = [];
        foreach (range(1, 30) as $index) {
            $code = '1110050'.str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $lines[] = new TrialBalanceLine($code, 'BANCO '.$index, 100.0, 50.0, 20.0, 130.0, true);
            $thirdParties[$code] = [
                new TrialBalanceByThirdPartyEntry('1001', 'ANA PEREZ', 30.0, 20.0),
                new TrialBalanceByThirdPartyEntry('2002', 'EMPRESA SAS', 20.0, 0.0),
            ];
        }
        $result = new TrialBalanceByThirdPartyResult(new TrialBalanceResult($lines, 9, 3000.0, 1500.0, 600.0, 3900.0), $thirdParties);

        $pdf = (new TrialBalanceByThirdPartyPdf(new Issuer('Municipio', '1'), $result, new TrialBalanceCriteria(5, '2026-01-01', '2026-03-31', '1', '2', ['01']), null, 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_report(): void
    {
        $result = new TrialBalanceByThirdPartyResult(new TrialBalanceResult([], 9, 0.0, 0.0, 0.0, 0.0), []);
        $pdf = (new TrialBalanceByThirdPartyPdf(new Issuer('', ''), $result, new TrialBalanceCriteria(5, '2026-01-01', '2026-03-31')))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
