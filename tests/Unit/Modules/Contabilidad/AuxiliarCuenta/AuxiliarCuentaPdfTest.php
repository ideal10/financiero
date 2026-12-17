<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuenta;

use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCriteria;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaEntry;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaPdf;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaResult;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaPdfTest extends TestCase
{
    public function test_it_lays_out_the_entries_on_landscape_pages(): void
    {
        $entries = array_map(
            fn (int $voucher): AuxiliarCuentaEntry => new AuxiliarCuentaEntry('2026-03-10', 5, 'Recibo', (string) $voucher, '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Pago', 100.0 * $voucher, 100.0, 0.0, 100.0 * ($voucher + 1)),
            range(1, 80),
        );
        $ledger = new AuxiliarCuentaResult('111005001', 'BANCO UNO', 100.0, $entries, 8000.0, 0.0, 8100.0);
        $criteria = new AuxiliarCuentaCriteria('111005001', '2026-03-01', '2026-03-31', '01', consolidated: true);

        $pdf = (new AuxiliarCuentaPdf(new Issuer('Municipio', '1'), $criteria, $ledger, null, 'jdoe', '10.0.0.1', '12/12/2026 10:00'))->build();
        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_ledger(): void
    {
        $ledger = new AuxiliarCuentaResult('', '', 0.0, [], 0.0, 0.0, 0.0);
        $criteria = new AuxiliarCuentaCriteria('111005001', '2026-03-01', '2026-03-31');

        $pdf = (new AuxiliarCuentaPdf(new Issuer('', ''), $criteria, $ledger))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
