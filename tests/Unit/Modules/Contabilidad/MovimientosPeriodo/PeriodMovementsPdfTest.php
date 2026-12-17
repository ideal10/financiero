<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\MovimientosPeriodo;

use Modules\Contabilidad\MovimientosPeriodo\PeriodMovementsCriteria;
use Modules\Contabilidad\MovimientosPeriodo\PeriodMovementsEntry;
use Modules\Contabilidad\MovimientosPeriodo\PeriodMovementsPdf;
use Modules\Contabilidad\MovimientosPeriodo\PeriodMovementsResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class PeriodMovementsPdfTest extends TestCase
{
    public function test_it_lays_out_the_vouchers_on_landscape_pages(): void
    {
        $entries = [];
        foreach (range(1, 40) as $voucher) {
            $entries[] = new PeriodMovementsEntry(true, '2026-03-10', '5', 'Recibo', '2', (string) $voucher, '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', 100.0, 0.0);
            $entries[] = new PeriodMovementsEntry(false, '2026-03-10', '5', 'Recibo', '2', (string) $voucher, '410505', 'INGRESOS', '01', '1001', 'ANA PEREZ', 'Abono', 0.0, 100.0);
        }

        $pdf = (new PeriodMovementsPdf(new Issuer('Municipio', '1'), new PeriodMovementsResult($entries, 4000.0, 4000.0), new PeriodMovementsCriteria('2026-03-01', '2026-03-31'), '', null, 'jdoe', '10.0.0.1', '12/12/2026 10:00'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_report(): void
    {
        $pdf = (new PeriodMovementsPdf(new Issuer('', ''), new PeriodMovementsResult([], 0.0, 0.0), new PeriodMovementsCriteria('2026-03-01', '2026-03-31', '5'), 'Recibo'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
