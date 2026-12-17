<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\RpCertificate;
use Modules\Presupuesto\Rp\RpCertificatePdf;
use App\Pdf\Signatory;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class RpCertificatePdfTest extends TestCase
{
    public function test_an_operating_rp_fits_one_page(): void
    {
        $pdf = $this->pdf($this->certificate(RpCertificate::OPERATING, 1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_breakdowns_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->certificate(RpCertificate::INVESTMENT, 25));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_both_budget_types_an_act_an_assignee_sectoral_codes_and_watermarks(): void
    {
        $certificate = $this->certificate(3, 3, ['document' => '900123', 'name' => 'CONSTRUCTORA ANDINA SAS']);
        $pdf = new RpCertificatePdf(new Issuer('Municipio', '1'), $certificate, null, 'jdoe', '10.0.0.1', ['/nonexistent/reversado.png']);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_an_empty_certificate(): void
    {
        $certificate = new RpCertificate('', '', '', '', 0.0, new Signatory('', ''));
        $pdf = new RpCertificatePdf(new Issuer('', ''), $certificate, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(RpCertificate $certificate): RpCertificatePdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new RpCertificatePdf($issuer, $certificate, null, 'jdoe', '10.0.0.1');
    }

    /**
     * @param  array{document: string, name: string}|null  $assignee
     */
    private function certificate(int $budgetType, int $lineCount, ?array $assignee = null): RpCertificate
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
                'account' => '2.1.2.02.02.008 - Servicios prestados a las empresas',
                'cpc' => '8399 - Otros servicios profesionales',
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
                'goal' => 'M1 - Apoyar 4 iniciativas',
                'source' => '1.2.1.0.00 - Ingresos corrientes de libre destinación',
                'account' => '2.3.2.02.02.008',
                'value' => 1000000.0,
            ];
            $items[] = ['code' => "45.01.1000.001.00-2025000000038875-{$index}", 'description' => 'Proyecto: Apoyo iniciativas - Meta: Apoyar 4 iniciativas - 1.2.1.0.00 Ingresos corrientes', 'value' => 1000000.0];
        }

        return new RpCertificate(
            '412',
            '12/11/2026',
            '371',
            '2026',
            $lineCount * 1000000.0,
            new Signatory('LUZ MURILLO', 'SECRETARIA DE HACIENDA'),
            validityType: 'Vigencia Actual',
            procurementPlan: '58',
            procurementMethod: 'CONTRATACION DIRECTA',
            budgetType: $budgetType,
            expenseType: 'ADQUISICIÓN DE BIENES Y SERVICIOS',
            sectorCode: '45',
            sectorName: 'GOBIERNO TERRITORIAL',
            isContract: $budgetType !== 3,
            contractType: 'PRESTACIÓN DE SERVICIOS',
            actNumber: '1',
            actDate: '11/11/2026',
            contractNumber: '165',
            beneficiaryDocument: '1001234567',
            beneficiaryName: 'NURY YOLANDA ROMERO CASTAÑEDA',
            purpose: 'Prestación de servicios profesionales de apoyo a la gestión de la Secretaría de Gobierno',
            assignee: $assignee,
            section: 'ADMINISTRACIÓN CENTRAL',
            sectionComponent: 'ALCALDÍA',
            dependency: 'SECRETARIA DE GOBIERNO',
            operatingLines: $budgetType === RpCertificate::INVESTMENT ? [] : $operating,
            investmentLines: $budgetType === RpCertificate::OPERATING ? [] : $investment,
            items: $items,
            sectoralDetails: $assignee !== null ? [['code' => '1901', 'name' => 'Salud pública']] : [],
            sectoralExpenses: $assignee !== null ? [['code' => '190101', 'name' => 'Gasto en salud']] : [],
            madeBy: 'Carlos Vega',
        );
    }
}
