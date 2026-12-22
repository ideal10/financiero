<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\SolicitudCdpPrintRequest;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpPrintRequestTest extends TestCase
{
    public function test_it_reads_the_screen_form(): void
    {
        $print = SolicitudCdpPrintRequest::fromForm([
            'id' => '12', 'consecutivo' => '371', 'fechaSolicitud' => '2026-11-12', 'fechaVencimiento' => '2027-03-12',
            'tipoPresupuesto' => '2', 'tipoGasto' => '', 'areaSolicitante' => 'Secretaría de Salud', 'codArea' => '4',
            'codPaa' => '58', 'modalidad' => 'CONTRATACION DIRECTA', 'objeto' => 'Vacunación', 'codSector' => '19',
            'nombreSector' => 'Salud', 'tipoDocumento' => '2', 'tipoContrato' => '0', 'numeroActo' => '45', 'fechaActo' => '2026-11-10',
            'estado' => 'N', 'data' => '[]', 'vigencias_futuras' => '{}',
        ]);

        $this->assertSame([12, '371', '2026-11-12', '2027-03-12'], [$print->id, $print->number, $print->requestDate, $print->expiryDate]);
        $this->assertSame([SolicitudCdpPrintRequest::INVESTMENT, 'Secretaría de Salud', '4'], [$print->budgetType, $print->requestingArea, $print->requestingAreaCode]);
        $this->assertSame(['58', 'CONTRATACION DIRECTA', 'Vacunación'], [$print->procurementPlan, $print->procurementMethod, $print->purpose]);
        $this->assertSame(['19', 'Salud', 2, '45', '2026-11-10'], [$print->sectorCode, $print->sectorName, $print->documentType, $print->actNumber, $print->actDate]);
        $this->assertSame('2026', $print->fiscalYear());
        $this->assertSame('SECRETARÍA DE SALUD', $print->requester());
        $this->assertTrue($print->isVoided());
    }

    public function test_the_office_secretary_requests_operating_expenses(): void
    {
        $print = SolicitudCdpPrintRequest::fromForm(['tipoPresupuesto' => '1', 'areaSolicitante' => 'Gobierno', 'estado' => 'S']);

        $this->assertSame('EL SECRETARIO DE DESPACHO', $print->requester());
        $this->assertFalse($print->isVoided());
    }

    public function test_dates_print_as_day_month_year_or_as_posted(): void
    {
        $this->assertSame('12/11/2026', SolicitudCdpPrintRequest::printedDate('2026-11-12'));
        $this->assertSame('', SolicitudCdpPrintRequest::printedDate(''));
        $this->assertSame('12/11/2026', SolicitudCdpPrintRequest::printedDate('12/11/2026'));
    }

    public function test_a_saved_request_prints_as_its_screen_posts_it(): void
    {
        $print = SolicitudCdpPrintRequest::fromSaved([
            'id' => 12, 'number' => 371, 'requestDate' => '2026-11-12', 'expiryDate' => '2027-03-12', 'budgetType' => '2', 'expenseType' => '', 'areaName' => 'Secretaría de Salud', 'areaCode' => '4',
            'procurement' => ['code' => '58', 'method' => 'CONTRATACION DIRECTA'], 'purpose' => 'Vacunación', 'sector' => '19', 'sectorName' => 'Salud', 'documentType' => 2, 'contractType' => 0,
            'actNumber' => '45', 'actDate' => '2026-11-10', 'status' => 'N',
        ]);

        $this->assertEquals(SolicitudCdpPrintRequest::fromForm([
            'id' => '12', 'consecutivo' => '371', 'fechaSolicitud' => '2026-11-12', 'fechaVencimiento' => '2027-03-12', 'tipoPresupuesto' => '2', 'tipoGasto' => '',
            'areaSolicitante' => 'Secretaría de Salud', 'codArea' => '4', 'codPaa' => '58', 'modalidad' => 'CONTRATACION DIRECTA', 'objeto' => 'Vacunación', 'codSector' => '19',
            'nombreSector' => 'Salud', 'tipoDocumento' => '2', 'tipoContrato' => '0', 'numeroActo' => '45', 'fechaActo' => '2026-11-10', 'estado' => 'N',
        ]), $print);
    }
}
