<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarTercero;

use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsCriteria;
use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsEntry;
use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsPdf;
use Modules\Contabilidad\AuxiliarTercero\ThirdPartyMovementsResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ThirdPartyMovementsPdfTest extends TestCase
{
    public function test_it_lays_out_the_lines_on_landscape_pages(): void
    {
        $entries = array_map(
            fn (int $voucher): ThirdPartyMovementsEntry => new ThirdPartyMovementsEntry('2026-03-10', '5', 'Recibo', '2', (string) $voucher, '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Abono', 10.0 * $voucher, 10.0, 0.0, 10.0 * ($voucher + 1)),
            range(1, 80),
        );
        $movements = new ThirdPartyMovementsResult('1001', 'ANA PEREZ', 10.0, $entries, 800.0, 0.0, 810.0);
        $criteria = new ThirdPartyMovementsCriteria('1001', '2026-03-01', '2026-03-31', '2026', '01');

        $pdf = (new ThirdPartyMovementsPdf(new Issuer('Municipio', '1'), $criteria, $movements, null, 'jdoe', '10.0.0.1', '12/12/2026 10:00'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_report(): void
    {
        $criteria = new ThirdPartyMovementsCriteria('1001', '2026-03-01', '2026-03-31', '2026');

        $pdf = (new ThirdPartyMovementsPdf(new Issuer('', ''), $criteria, new ThirdPartyMovementsResult('1001', '', 0.0, [], 0.0, 0.0, 0.0)))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
