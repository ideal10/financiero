<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\ContractRegistrationPrintRequest;
use PHPUnit\Framework\TestCase;

final class ContractRegistrationPrintRequestTest extends TestCase
{
    public function test_it_reads_the_screen_form(): void
    {
        $print = ContractRegistrationPrintRequest::fromForm([
            'consecutivo' => '287', 'fecha' => '2026-11-12', 'codCdp' => '371', 'valor' => '12,500,000.50',
            'codPaa' => '58', 'nombreModalidad' => 'CONTRATACION DIRECTA', 'tipoDocumento' => '1', 'tipoContrato' => '4',
            'numeroContrato' => 'CPS-165', 'numero_acto' => '', 'fecha_acto' => '', 'duracion_meses' => '3', 'duracion_dias' => '15',
            'garantias' => 'S', 'terceroDoc' => '1001', 'terceroName' => 'NURY ROMERO', 'numCuentaBanco' => '123-456',
            'objeto' => 'Apoyo', 'formaPago' => 'Mensual', 'estado' => 'N', 'items' => '[]',
        ]);

        $this->assertSame(['287', '2026-11-12', '371', 12500000.5], [$print->number, $print->date, $print->cdpNumber, $print->amount]);
        $this->assertSame(['58', 'CONTRATACION DIRECTA'], [$print->procurementPlan, $print->procurementMethod]);
        $this->assertSame([ContractRegistrationPrintRequest::CONTRACT, 4, 'CPS-165'], [$print->documentType, $print->contractType, $print->contractNumber]);
        $this->assertSame(['3', '15', true], [$print->durationMonths, $print->durationDays, $print->hasGuarantees]);
        $this->assertSame(['1001', 'NURY ROMERO', '123-456'], [$print->contractorDocument, $print->contractorName, $print->bankAccount]);
        $this->assertSame(['Apoyo', 'Mensual'], [$print->purpose, $print->paymentTerms]);
        $this->assertSame('2026', $print->fiscalYear());
        $this->assertTrue($print->isVoided());
    }

    public function test_an_empty_form_reads_as_blank(): void
    {
        $print = ContractRegistrationPrintRequest::fromForm([]);

        $this->assertSame(['', 0.0, 0, false, ''], [$print->number, $print->amount, $print->documentType, $print->hasGuarantees, $print->fiscalYear()]);
        $this->assertFalse($print->isVoided());
    }

    public function test_dates_print_as_day_month_year(): void
    {
        $this->assertSame('12/11/2026', ContractRegistrationPrintRequest::printedDate('2026-11-12'));
        $this->assertSame('', ContractRegistrationPrintRequest::printedDate(''));
        $this->assertSame('', ContractRegistrationPrintRequest::printedDate('12/11/2026'));
    }
}
