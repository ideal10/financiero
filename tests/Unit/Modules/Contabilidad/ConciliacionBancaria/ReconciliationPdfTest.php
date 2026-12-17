<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ReconciliationPdf;
use App\Pdf\Signatory;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ReconciliationPdfTest extends TestCase
{
    public function test_it_lays_out_the_balances_vouchers_notes_and_signers(): void
    {
        $notes = array_fill(0, 30, ['date' => '2026-10-31', 'type' => 'D', 'voucher_name' => 'egreso', 'voucher_number' => '1', 'note' => 'Diferencia en la consignación', 'debit' => 0.0, 'credit' => 50.0]);
        $signers = [new Signatory('ANA', 'CONTADORA'), new Signatory('LUIS', 'TESORERO'), new Signatory('EVA', 'ALCALDESA')];
        $pdf = new ReconciliationPdf(new Issuer('Municipio', '1'), ReconciliationExportFixture::export(40), $notes, $signers, '11/12/2026', 'Ana Pérez', null, 'ana', '10.0.0.1');

        $pdf->render();

        $this->assertLessThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_without_vouchers_notes_or_signers(): void
    {
        $pdf = new ReconciliationPdf(new Issuer('', ''), ReconciliationExportFixture::export(0, exportReconciled: true), [], [], '11/12/2026');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
