<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpPrintRequest;
use PHPUnit\Framework\TestCase;

final class CdpPrintRequestTest extends TestCase
{
    public function test_it_reads_the_screen_form(): void
    {
        $print = CdpPrintRequest::fromForm([
            'idcomp' => '371', 'vigencia' => '2026', 'fecha' => '2026-11-12', 'tipomov' => '402',
            'solicita' => 'SECRETARIA DE GOBIERNO', 'objeto' => 'Apoyo', 'user' => 'cvega', 'estado' => 'N',
            'dvalor' => ['100', 200], 'dsecPresupuestal' => ['16 - Alcaldía'], 'dvigGasto' => ['1 - Vigencia actual'], 'dmedioPago' => ['CSF'],
        ]);

        $this->assertSame('371', $print->number);
        $this->assertSame('12/11/2026', $print->printedDate());
        $this->assertSame('12/03/2027', $print->expiryDate());
        $this->assertSame(['100', '200'], $print->lineValues);
        $this->assertSame(['16 - Alcaldía'], $print->budgetSections);
        $this->assertTrue($print->isReversal());
        $this->assertFalse($print->isCreation());
        $this->assertTrue($print->isVoided());
    }

    public function test_a_creation_movement_is_neither_a_reversal_nor_voided(): void
    {
        $print = CdpPrintRequest::fromForm(['idcomp' => '1', 'vigencia' => '2026', 'fecha' => '2026-01-31', 'tipomov' => '201', 'estado' => 'S']);

        $this->assertTrue($print->isCreation());
        $this->assertFalse($print->isReversal());
        $this->assertFalse($print->isVoided());
        $this->assertSame('31/05/2026', $print->expiryDate());
    }

    public function test_an_empty_form_defaults_to_today(): void
    {
        $print = CdpPrintRequest::fromForm([]);

        $this->assertSame('0', $print->number);
        $this->assertSame(date('d/m/Y'), $print->printedDate());
        $this->assertSame([], $print->lineValues);
    }
}
