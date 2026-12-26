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
    public function test_una_nota_cabe_en_una_pagina_con_sus_firmas(): void
    {
        $pdf = $this->pdf()->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_la_que_no_esta_activa_lleva_la_marca_de_agua(): void
    {
        $watermark = dirname(__DIR__, 5).'/assets/img/anulado.png';

        $this->assertGreaterThan(
            strlen($this->pdf(watermark: $watermark)->render()->Output('', 'S')),
            strlen($this->pdf('N', $watermark)->render()->Output('', 'S')),
        );
    }

    public function test_sin_firmantes_queda_el_espacio_para_firmar_a_mano(): void
    {
        $this->assertSame(1, $this->pdf(signatories: [])->render()->getNumPages());
    }

    /**
     * @param  list<Signatory>|null  $signatories
     */
    private function pdf(string $status = 'S', string $watermark = '', ?array $signatories = null): NotaBancariaPdf
    {
        $note = new NotaBancariaDetail(7, '2026-03-10', '2026', 'GMF MARZO', $status, 'Jane Doe', [
            ['cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'document' => 'EXT-1', 'bank_account' => '123-45', 'account' => '111005', 'bank' => '800', 'bank_name' => 'BANCO AGRARIO', 'charge' => '01', 'charge_type' => 'G', 'charge_name' => 'GRAVAMEN', 'value' => 1000.0],
        ], $status === 'S' ? null : ['date' => '2026-03-11', 'reason' => 'NOTA DUPLICADA EN EL EXTRACTO', 'user' => 'jdoe'], [
            ['account' => '111005', 'name' => 'AGRARIO', 'detail' => 'Nota bancaria G - 01', 'debit' => 0.0, 'credit' => 1000.0],
            ['account' => '5105', 'name' => 'GMF', 'detail' => 'Nota bancaria G - 01', 'debit' => 1000.0, 'credit' => 0.0],
        ]);
        $budget = [['rubro' => '1.2.05.02 - 1.3.2.2.03 - 16 - CSF', 'rubro_name' => 'DEPOSITOS', 'source' => '1.3.2.2.03', 'source_name' => 'SGP', 'value' => 1000.0]];

        return new NotaBancariaPdf(new Issuer('Municipio', '1'), $note, 'MIL PESOS M/CTE', $budget, $signatories ?? [new Signatory('ANA PEREZ', 'Tesorera'), new Signatory('', 'Beneficiario')], null, 'jdoe', '10.0.0.1', $watermark);
    }
}
