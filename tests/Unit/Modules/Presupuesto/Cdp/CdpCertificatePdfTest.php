<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpCertificate;
use Modules\Presupuesto\Cdp\CdpCertificatePdf;
use App\Pdf\Signatory;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class CdpCertificatePdfTest extends TestCase
{
    public function test_an_operating_cdp_fits_one_page(): void
    {
        $pdf = $this->pdf($this->certificate(CdpCertificate::OPERATING, 1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_breakdowns_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->certificate(CdpCertificate::INVESTMENT, 25));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_both_budget_types_future_years_sectoral_codes_and_watermarks(): void
    {
        $certificate = $this->certificate(3, 3, [
            'agreementNumber' => 'ACUERDO 010',
            'purpose' => 'Obra de varias vigencias',
            'total' => 5000000.0,
            'rows' => [['year' => '2027', 'sector' => 'Transporte', 'source' => 'SGP', 'project' => 'Vías', 'value' => 5000000.0]],
        ]);
        $pdf = new CdpCertificatePdf(new Issuer('Municipio', '1'), $certificate, null, 'jdoe', '10.0.0.1', ['/nonexistent/reversado.png']);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_an_empty_certificate(): void
    {
        $certificate = new CdpCertificate('', '', '', '', 0.0, new Signatory('', ''));
        $pdf = new CdpCertificatePdf(new Issuer('', ''), $certificate, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(CdpCertificate $certificate): CdpCertificatePdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new CdpCertificatePdf($issuer, $certificate, null, 'jdoe', '10.0.0.1');
    }

    /**
     * @param  array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}|null  $futureYears
     */
    private function certificate(int $budgetType, int $lineCount, ?array $futureYears = null): CdpCertificate
    {
        $operating = [];
        $investment = [];
        $items = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $operating[] = [
                'budgetType' => '2.1 - Funcionamiento',
                'expenseType' => '2.1.2 - Adquisición de bienes y servicios',
                'expenseDivision' => '2.1.2.02 - Adquisiciones diferentes de activos',
                'expenseSubdivision' => '2.1.2.02.02 - Adquisición de servicios',
                'account' => '2.1.2.02.02.010 - Viáticos de los funcionarios en comisión',
                'cpc' => ' - ',
                'source' => '1.2.1.0.00 - Ingresos corrientes de libre destinación',
                'value' => 1000000.0,
            ];
            $investment[] = [
                'sector' => '45 - Gobierno territorial',
                'program' => '4501 - Fortalecimiento de la convivencia y la seguridad ciudadana',
                'subprogram' => '45011000 - Intersubsectorial Gobierno',
                'product' => '4501001 - Servicio de asistencia técnica',
                'indicator' => '450100100 - Instancias territoriales asistidas técnicamente',
                'bpin' => '2025000000038875 - Apoyo iniciativas para la promoción de la convivencia y la participación ciudadana',
                'goal' => ' - ',
                'source' => '1.2.1.0.00 - Ingresos corrientes de libre destinación',
                'account' => '2.3.2.02.02.008',
                'value' => 1000000.0,
            ];
            $items[] = ['code' => "45.01.1000.001.00-2025000000038875-{$index}", 'description' => 'Proyecto: Apoyo iniciativas - Meta: - 1.2.1.0.00 Ingresos corrientes', 'value' => 1000000.0];
        }

        return new CdpCertificate(
            '365',
            '12/11/2026',
            '12/03/2027',
            '2026',
            $lineCount * 1000000.0,
            new Signatory('LUZ MURILLO', 'SECRETARIA DE HACIENDA'),
            validityType: 'Vigencia Actual',
            procurementPlan: 'NO APLICA',
            procurementMethod: 'CONTRATACION DIRECTA',
            budgetType: $budgetType,
            expenseType: 'ADQUISICIÓN DE BIENES Y SERVICIOS',
            sectorCode: '45',
            sectorName: 'GOBIERNO TERRITORIAL',
            isContract: $budgetType === CdpCertificate::INVESTMENT,
            contractType: 'PRESTACIÓN DE SERVICIOS',
            actNumber: '1',
            actDate: '11/11/2026',
            purpose: 'Por medio del cual se confiere la comisión a un funcionario y se autoriza el pago de viáticos',
            section: 'ADMINISTRACIÓN CENTRAL',
            sectionComponent: 'ADMINISTRACION CENTRAL',
            dependency: 'SECRETARIA DE GOBIERNO',
            operatingLines: $budgetType === CdpCertificate::INVESTMENT ? [] : $operating,
            investmentLines: $budgetType === CdpCertificate::OPERATING ? [] : $investment,
            futureYears: $futureYears,
            items: $items,
            sectoralDetails: $futureYears !== null ? [['code' => '1901', 'name' => 'Salud pública']] : [],
            sectoralExpenses: $futureYears !== null ? [['code' => '190101', 'name' => 'Gasto en salud']] : [],
            madeBy: 'Admin',
        );
    }
}
