<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use App\Budget\Signatory;
use Modules\Contratacion\RegistroContrato\ContractRegistration;
use Modules\Contratacion\RegistroContrato\ContractRegistrationPdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ContractRegistrationPdfTest extends TestCase
{
    public function test_an_operating_registration_fits_one_page(): void
    {
        $pdf = $this->pdf($this->registration(ContractRegistration::OPERATING, 1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_scopes_and_breakdowns_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->registration(ContractRegistration::INVESTMENT, 25));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_both_budget_types_an_act_and_watermarks(): void
    {
        $registration = $this->registration(ContractRegistration::BOTH, 3);
        $pdf = new ContractRegistrationPdf(new Issuer('Municipio', '1'), $registration, null, 'jdoe', '10.0.0.1', ['/nonexistent/anulado.png']);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_an_empty_registration(): void
    {
        $registration = new ContractRegistration('', '', '', '', 0.0, new Signatory('', ''));
        $pdf = new ContractRegistrationPdf(new Issuer('', ''), $registration, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(ContractRegistration $registration): ContractRegistrationPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new ContractRegistrationPdf($issuer, $registration, null, 'jdoe', '10.0.0.1');
    }

    private function registration(int $budgetType, int $lineCount): ContractRegistration
    {
        $scope = [];
        $operating = [];
        $investment = [];
        $items = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $scope[] = ['description' => 'Resma de papel carta 75 g', 'unit' => 'UND', 'quantity' => 10.0, 'unitValue' => 18500.0, 'total' => 185000.0];
            $operating[] = [
                'budgetType' => '2.1 - Funcionamiento',
                'expenseType' => '2.1.2 - Adquisición de bienes y servicios',
                'expenseDivision' => '2.1.2.01 - Adquisición de activos no financieros',
                'expenseSubdivision' => '2.1.2.01.01 - Activos fijos',
                'account' => '2.1.2.01.01.003 - Maquinaria y equipo',
                'cpc' => '3214 - Papel',
                'source' => '1.2.1.0.00 - Ingresos corrientes de libre destinación',
                'value' => 185000.0,
            ];
            $investment[] = [
                'sector' => '45 - Gobierno territorial',
                'program' => '4501 - Fortalecimiento de la convivencia',
                'subprogram' => '45011000 - Intersubsectorial Gobierno',
                'product' => '4501001 - Servicio de asistencia técnica',
                'indicator' => '450100100 - Instancias asistidas',
                'bpin' => '2025000000038875 - Apoyo iniciativas de convivencia',
                'goal' => 'M1 - Apoyar 4 iniciativas',
                'source' => '1.2.1.0.00 - ICLD',
                'account' => '2.3.2.02.02.008',
                'value' => 185000.0,
            ];
            $items[] = ['code' => "2.1.2.01.01.003-1.2.1.0.0{$index}", 'description' => 'Maquinaria y equipo - 1.2.1.0.00 Ingresos corrientes de libre destinación', 'value' => 185000.0];
        }

        return new ContractRegistration(
            '287',
            '12/11/2026',
            '371',
            '2026',
            $lineCount * 185000.0,
            new Signatory('CARLOS HERNAN VEGA MURCIA', 'PROFESIONAL DE CONTRATACIÓN'),
            procurementPlan: '58',
            procurementMethod: 'MÍNIMA CUANTÍA',
            budgetType: $budgetType,
            isContract: $budgetType !== ContractRegistration::BOTH,
            isAdministrativeAct: $budgetType === ContractRegistration::BOTH,
            contractType: 'Suministro y/o compraventa',
            contractNumber: 'MC-012',
            actNumber: '45',
            actDate: '10/11/2026',
            durationMonths: '1',
            durationDays: '0',
            hasGuarantees: true,
            contractorDocument: '900123456',
            contractorName: 'PAPELERÍA EL CENTRO SAS',
            bankAccount: 'Bancolombia - Ahorros - 123456789',
            purpose: 'Suministro de papelería y útiles de oficina para las dependencias de la administración municipal',
            paymentTerms: 'Un pago contra entrega, previa certificación del supervisor',
            scope: $scope,
            operatingLines: $budgetType === ContractRegistration::INVESTMENT ? [] : $operating,
            investmentLines: $budgetType === ContractRegistration::OPERATING ? [] : $investment,
            items: $items,
            madeBy: 'Carlos hernan vega murcia',
        );
    }
}
