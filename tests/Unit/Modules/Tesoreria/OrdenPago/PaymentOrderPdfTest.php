<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use App\Pdf\Signatory;
use App\Pdf\Issuer;
use Modules\Tesoreria\OrdenPago\PaymentOrder;
use Modules\Tesoreria\OrdenPago\PaymentOrderPdf;
use PHPUnit\Framework\TestCase;

final class PaymentOrderPdfTest extends TestCase
{
    public function test_a_short_payment_order_fits_one_page(): void
    {
        $pdf = $this->pdf($this->order(1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_tables_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->order(25));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_an_operating_order_for_an_administrative_act(): void
    {
        $pdf = $this->pdf($this->order(3, PaymentOrder::OPERATING, isContract: false));

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_stamps_voided_and_reversed_orders(): void
    {
        $watermarks = ['N' => $this->repositoryPath('assets/img/anulado.png'), 'R' => $this->repositoryPath('assets/img/reversado.png')];

        foreach (['N', 'R'] as $status) {
            $pdf = new PaymentOrderPdf(new Issuer('Municipio', '1'), $this->order(2, status: $status), null, 'jdoe', '10.0.0.1', $watermarks);

            $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
        }
    }

    public function test_it_renders_an_order_without_accounting_entries(): void
    {
        $order = new PaymentOrder('1', '', '2026', '1', 100.0, 100.0, items: [
            ['code' => '2.1.2.02.02.008-1.2.1.0.00', 'description' => 'Servicios', 'value' => 100.0],
        ], signatories: [new Signatory('ANA PÉREZ', 'ALCALDE MUNICIPAL')]);
        $pdf = new PaymentOrderPdf(new Issuer('Municipio', '1'), $order);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_an_empty_payment_order(): void
    {
        $order = new PaymentOrder('', '', '', '', 0.0, 0.0);
        $pdf = new PaymentOrderPdf(new Issuer('', ''), $order, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(PaymentOrder $order): PaymentOrderPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new PaymentOrderPdf($issuer, $order, null, 'jdoe', '10.0.0.1');
    }

    private function order(
        int $lineCount,
        int $budgetType = PaymentOrder::INVESTMENT,
        bool $isContract = true,
        string $status = 'S',
    ): PaymentOrder {
        $operating = [];
        $investment = [];
        $items = [];
        $withholdings = [];
        $entries = [];
        for ($index = 0; $index < $lineCount; $index++) {
            if ($budgetType === PaymentOrder::OPERATING) {
                $operating[] = [
                    'budgetType' => '2.1 - Funcionamiento',
                    'expenseType' => '2.1.2 - Adquisición de bienes y servicios',
                    'expenseDivision' => '2.1.2.02 - Adquisiciones diferentes de activos',
                    'expenseSubdivision' => '2.1.2.02.02 - Adquisición de servicios',
                    'account' => '2.1.2.02.02.008 - Servicios prestados a las empresas',
                    'cpc' => '8399',
                    'source' => '1.2.1.0.00 - Ingresos corrientes de libre destinación',
                    'value' => 100000.0,
                ];
            } else {
                $investment[] = [
                    'sector' => '19 - Salud y protección social',
                    'program' => '1905 - Salud pública',
                    'subprogram' => '19050300 - Intersubsectorial salud',
                    'product' => '1905030 - Servicio de gestión del riesgo',
                    'indicator' => '190503019 - Campañas realizadas',
                    'bpin' => '2025000038879 - Implementación de las actividades de la salud pública',
                    'goal' => '19.15 - Realizar 4 campañas de gestión del riesgo en el municipio',
                    'source' => '1.2.4.2.02 - SGP-Salud',
                    'account' => '2.3.2.02.02.009',
                    'value' => 100000.0,
                ];
            }
            $items[] = [
                'code' => '19.05.0300.019.00-2025000038879-1.2.4.2.02',
                'description' => 'Proyecto: Implementación de las actividades de la salud pública - Meta: 1.2.4.2.02 SGP-Salud',
                'value' => 100000.0,
            ];
            $withholdings[] = ['name' => '01 - RETENCION TURISMO 2%', 'base' => 100000.0, 'percentage' => '2.00', 'value' => 2000.0];
            $entries[] = ['account' => '240102001', 'name' => 'PROYECTOS DE INVERSIÓN', 'detail' => 'Causación servicios', ...PaymentOrder::entrySide(0.0, 100000.0)];
        }

        return new PaymentOrder(
            number: '14474',
            date: '11/11/2026',
            fiscalYear: '2026',
            budgetRegistration: '675',
            amount: 100000.0 * $lineCount,
            amountToPay: 98000.0 * $lineCount,
            withholdingsAmount: 2000.0 * $lineCount,
            withholdingBase: 100000.0 * $lineCount,
            vat: 0.0,
            procurementPlan: '58',
            procurementMethod: 'CONTRATACION DIRECTA',
            budgetType: $budgetType,
            expenseType: 'ADQUISICIÓN DE BIENES Y SERVICIOS',
            sectorCode: '19',
            sectorName: 'SALUD Y PROTECCION SOCIAL',
            isContract: $isContract,
            contractNumber: 'CPS 165',
            contractType: 'PRESTACIÓN DE SERVICIOS',
            actNumber: '10',
            actDate: '01/02/2026',
            beneficiaryName: 'NURY ROMERO',
            beneficiaryDocument: '52030162',
            detail: 'Tercer pago CPS 165',
            withholdings: $withholdings,
            operatingLines: $operating,
            investmentLines: $investment,
            items: $items,
            accountingEntries: $entries,
            signatories: [new Signatory('NURY ROMERO', 'Beneficiario'), new Signatory('ANA PÉREZ', 'ALCALDE MUNICIPAL')],
            madeBy: 'Carlos Vega',
            status: $status,
        );
    }

    private function repositoryPath(string $path): string
    {
        return dirname(__DIR__, 5).'/'.$path;
    }
}
