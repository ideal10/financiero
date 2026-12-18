<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Tesoreria\NotaBancaria\NotaBancariaDetail;
use Modules\Tesoreria\NotaBancaria\NotaBancariaPdf;
use PHPUnit\Framework\TestCase;

final class NotaBancariaPdfTest extends TestCase
{
    public function test_a_note_fits_one_page_with_its_signers(): void
    {
        $pdf = $this->pdf()->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_note_that_is_not_active_carries_the_watermark(): void
    {
        $watermark = [dirname(__DIR__, 5).'/assets/img/anulado.png'];

        $this->assertGreaterThan(
            strlen($this->pdf(watermarks: $watermark)->render()->Output('', 'S')),
            strlen($this->pdf('N', $watermark)->render()->Output('', 'S')),
        );
    }

    /**
     * @param  list<string>  $watermarks
     */
    private function pdf(string $status = 'S', array $watermarks = []): NotaBancariaPdf
    {
        $note = new NotaBancariaDetail(7, '2026-03-10', '2026', 'GMF MARZO', '101', $status, 'jdoe', [
            ['cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'document' => 'EXT-1', 'bank_account' => '123-45', 'bank' => '800', 'bank_name' => 'BANCO AGRARIO', 'charge' => '01', 'charge_type' => 'G', 'charge_name' => 'GRAVAMEN', 'value' => 1000.0],
        ], $status === 'S' ? null : ['date' => '2026-03-11', 'reason' => 'NOTA DUPLICADA EN EL EXTRACTO', 'user' => 'jdoe'], [
            ['account' => '111005', 'name' => 'AGRARIO', 'third_party' => '800', 'cost_center' => '01', 'detail' => 'Nota bancaria G - 01', 'debit' => 0.0, 'credit' => 1000.0],
            ['account' => '5105', 'name' => 'GMF', 'third_party' => '800', 'cost_center' => '01', 'detail' => 'Nota bancaria G - 01', 'debit' => 1000.0, 'credit' => 0.0],
        ]);

        return new NotaBancariaPdf(new Issuer('Municipio', '1'), $note, [new Signatory('ANA PEREZ', 'Tesorera'), new Signatory('', 'Beneficiario')], 'Jane Doe', null, 'jdoe', '10.0.0.1', $watermarks);
    }
}
