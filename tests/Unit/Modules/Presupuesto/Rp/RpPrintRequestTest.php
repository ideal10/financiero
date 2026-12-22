<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\RpPrintRequest;
use PHPUnit\Framework\TestCase;

final class RpPrintRequestTest extends TestCase
{
    public function test_it_reads_the_screen_form(): void
    {
        $print = RpPrintRequest::fromForm([
            'idcomp' => '412', 'numerocdp' => '371', 'vigencia' => '2026', 'fecha' => '2026-11-12', 'tipomov' => '402',
            'tercero' => '1001', 'ntercero' => 'NURY ROMERO', 'objeto' => 'Apoyo', 'ncontrato' => '165',
            'solicita' => 'SECRETARIA DE GOBIERNO', 'user' => 'cvega', 'estadoc' => 'ANULADO',
            'dsecPresupuestal' => ['16 - Alcaldía'], 'dvigGasto' => ['1 - Vigencia actual'], 'dmedioPago' => ['CSF', 7],
        ]);

        $this->assertSame(['412', '371', '2026', '402'], [$print->number, $print->cdpNumber, $print->fiscalYear, $print->movementType]);
        $this->assertSame(['1001', 'NURY ROMERO', 'Apoyo', '165'], [$print->beneficiaryDocument, $print->beneficiaryName, $print->purpose, $print->contractNumber]);
        $this->assertSame(['SECRETARIA DE GOBIERNO', 'cvega'], [$print->requestingArea, $print->madeByLogin]);
        $this->assertSame('12/11/2026', $print->printedDate());
        $this->assertSame(['16 - Alcaldía'], $print->budgetSections);
        $this->assertSame(['1 - Vigencia actual'], $print->expenseValidities);
        $this->assertSame(['CSF', '7'], $print->paymentMeans);
        $this->assertTrue($print->isReversal());
        $this->assertTrue($print->isVoided());
    }

    public function test_a_creation_movement_is_neither_a_reversal_nor_voided(): void
    {
        $print = RpPrintRequest::fromForm(['idcomp' => '1', 'vigencia' => '2026', 'fecha' => '2026-01-31', 'tipomov' => '201', 'estadoc' => 'ACTIVO']);

        $this->assertFalse($print->isReversal());
        $this->assertFalse($print->isVoided());
        $this->assertSame('31/01/2026', $print->printedDate());
    }

    public function test_an_empty_form_defaults_to_today(): void
    {
        $print = RpPrintRequest::fromForm([]);

        $this->assertSame('', $print->number);
        $this->assertSame(date('d/m/Y'), $print->printedDate());
        $this->assertSame([], $print->budgetSections);
    }

    public function test_an_unreadable_date_prints_as_posted(): void
    {
        $this->assertSame('no es fecha', RpPrintRequest::fromForm(['fecha' => 'no es fecha'])->printedDate());
    }

    public function test_a_saved_rp_prints_as_its_screen_posts_it(): void
    {
        $print = RpPrintRequest::fromSaved([
            'number' => 412, 'cdp' => 371, 'fiscalYear' => '2026', 'date' => '2026-11-12', 'movementType' => '201', 'thirdParty' => '1001', 'thirdPartyName' => 'NURY ROMERO',
            'purpose' => 'Apoyo', 'contract' => '165', 'requestedBy' => 'GOBIERNO', 'user' => 'cvega', 'statusName' => 'ANULADO',
            'lines' => [['budgetSection' => '16', 'budgetSectionName' => 'Alcaldía', 'expenseValidity' => '1', 'expenseValidityName' => 'Vigencia actual', 'paymentMethod' => 'CSF']],
        ]);

        $this->assertEquals(RpPrintRequest::fromForm([
            'idcomp' => '412', 'numerocdp' => '371', 'vigencia' => '2026', 'fecha' => '2026-11-12', 'tipomov' => '201', 'tercero' => '1001', 'ntercero' => 'NURY ROMERO',
            'objeto' => 'Apoyo', 'ncontrato' => '165', 'solicita' => 'GOBIERNO', 'user' => 'cvega', 'estadoc' => 'ANULADO',
            'dsecPresupuestal' => ['16 - Alcaldía'], 'dvigGasto' => ['1 - Vigencia actual'], 'dmedioPago' => ['CSF'],
        ]), $print);
        $this->assertTrue($print->isVoided());
    }
}
