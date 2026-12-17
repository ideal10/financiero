<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\SolicitudCdp;
use Modules\Presupuesto\Cdp\SolicitudCdpPdf;
use Modules\Presupuesto\Cdp\SolicitudCdpPrintRequest;
use App\Pdf\Signatory;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpPdfTest extends TestCase
{
    public function test_an_operating_request_fits_one_page(): void
    {
        $pdf = $this->pdf($this->request(SolicitudCdpPrintRequest::OPERATING, 1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_breakdowns_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->request(SolicitudCdpPrintRequest::INVESTMENT, 25));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_both_budget_types_an_act_sectoral_codes_future_years_and_watermarks(): void
    {
        $request = $this->request(3, 3, [
            'agreementNumber' => 'ACUERDO 010',
            'purpose' => 'Obra de varias vigencias',
            'total' => 5000000.0,
            'rows' => [['year' => '2027', 'sector' => 'Transporte', 'source' => 'SGP', 'project' => 'Vías', 'value' => 5000000.0]],
        ]);
        $pdf = new SolicitudCdpPdf(new Issuer('Municipio', '1'), $request, null, 'jdoe', '10.0.0.1', ['/nonexistent/anulado.png']);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_an_empty_request(): void
    {
        $request = new SolicitudCdp('', '', '', '', '', new Signatory('', ''));
        $pdf = new SolicitudCdpPdf(new Issuer('', ''), $request, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(SolicitudCdp $request): SolicitudCdpPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new SolicitudCdpPdf($issuer, $request, null, 'jdoe', '10.0.0.1');
    }

    /**
     * @param  array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}|null  $futureYears
     */
    private function request(int $budgetType, int $lineCount, ?array $futureYears = null): SolicitudCdp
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
                'sector' => '19 - Salud y protección social',
                'program' => '1905 - Salud pública',
                'subprogram' => '19050300 - Intersubsectorial',
                'product' => '1905030 - Servicio de vacunación',
                'indicator' => '190503001 - Personas vacunadas',
                'bpin' => '2025000038879 - Salud pública 2026',
                'goal' => 'M1 - Vacunar 2.000 personas',
                'source' => '1.2.4.3.03 - SGP Salud',
                'account' => '2.3.2.02.02.009',
                'value' => 1000000.0,
            ];
            $items[] = ['code' => "19.05.0300.030.01-2025000038879-M1-{$index}", 'description' => 'Proyecto: Salud pública 2026 - Meta: Vacunar 2.000 personas - 1.2.4.3.03 SGP Salud', 'value' => 1000000.0];
        }

        return new SolicitudCdp(
            '371',
            '12/11/2026',
            '12/03/2027',
            '2026',
            $budgetType === SolicitudCdpPrintRequest::OPERATING ? 'EL SECRETARIO DE DESPACHO' : 'SECRETARÍA DE SALUD',
            new Signatory('ESNEIDER FABIAN MARULANDA LOPEZ', 'ALCALDE MUNICIPAL'),
            procurementPlan: '58',
            procurementMethod: 'CONTRATACION DIRECTA',
            budgetType: $budgetType,
            expenseType: 'ADQUISICIÓN DE BIENES Y SERVICIOS',
            sectorCode: '19',
            sectorName: 'SALUD Y PROTECCIÓN SOCIAL',
            isContract: $budgetType !== 3,
            contractType: 'PRESTACIÓN DE SERVICIOS',
            actNumber: '45',
            actDate: '10/11/2026',
            purpose: 'Apoyo a la jornada de vacunación municipal',
            section: 'ADMINISTRACIÓN CENTRAL',
            sectionComponent: 'ALCALDÍA',
            dependency: 'SECRETARÍA DE SALUD',
            operatingLines: $budgetType === SolicitudCdpPrintRequest::INVESTMENT ? [] : $operating,
            investmentLines: $budgetType === SolicitudCdpPrintRequest::OPERATING ? [] : $investment,
            items: $items,
            sectoralDetails: $futureYears !== null ? [['code' => '1901', 'name' => 'Salud pública']] : [],
            sectoralExpenses: $futureYears !== null ? [['code' => '190101', 'name' => 'Gasto en salud']] : [],
            futureYears: $futureYears,
            madeBy: 'Luz omaira murillo hernan',
        );
    }
}
