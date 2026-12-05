<?php

declare(strict_types=1);

namespace Tests\Unit\Treasury\Disbursement;

use App\Budget\Signatory;
use App\Pdf\Issuer;
use App\Treasury\Disbursement\Disbursement;
use App\Treasury\Disbursement\DisbursementPdf;
use PHPUnit\Framework\TestCase;

final class DisbursementPdfTest extends TestCase
{
    public function test_a_short_disbursement_fits_one_page(): void
    {
        $pdf = $this->pdf($this->disbursement(1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_tables_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->disbursement(25));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_it_renders_an_operating_reversed_disbursement_split_into_third_party_accounts(): void
    {
        $disbursement = $this->disbursement(3, Disbursement::OPERATING, isContract: false, isActive: false, thirdParties: 3);
        $pdf = new DisbursementPdf(new Issuer('Municipio', '1'), $disbursement, null, 'jdoe', '10.0.0.1', $this->repositoryPath('assets/img/reversado.png'));

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_a_scanned_signature(): void
    {
        $disbursement = new Disbursement('1', '', '2026', '1', 0.0, 0.0, 0.0, signatories: [
            new Signatory('ANA PÉREZ', 'ALCALDE MUNICIPAL', $this->repositoryPath('assets/img/reversado.png')),
            new Signatory('LUIS GÓMEZ', 'SECRETARIO DE HACIENDA', '/nonexistent/firma.png'),
        ]);
        $pdf = new DisbursementPdf(new Issuer('Municipio', '1'), $disbursement);

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    public function test_it_renders_an_empty_disbursement(): void
    {
        $disbursement = new Disbursement('', '', '', '', 0.0, 0.0, 0.0);
        $pdf = new DisbursementPdf(new Issuer('', ''), $disbursement, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(Disbursement $disbursement): DisbursementPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new DisbursementPdf($issuer, $disbursement, null, 'jdoe', '10.0.0.1');
    }

    private function disbursement(
        int $lineCount,
        int $budgetType = Disbursement::INVESTMENT,
        bool $isContract = true,
        bool $isActive = true,
        int $thirdParties = 0,
    ): Disbursement {
        $items = [];
        $withholdings = [];
        $entries = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $items[] = [
                'code' => '19.05.0300.019.00-2025000038879-1.2.4.2.02',
                'description' => 'Proyecto: Implementación de las actividades de la salud pública - Meta: 1.2.4.2.02 SGP-Salud',
                'value' => 100000.0,
            ];
            $withholdings[] = ['name' => '01 - RETENCION TURISMO 2%', 'code' => '01', 'percentage' => '2.00', 'value' => 2000.0];
            $entries[] = ['account' => '240102001', 'name' => 'PROYECTOS DE INVERSIÓN', 'detail' => 'Pago servicios', ...Disbursement::netEntry(100000.0, 0.0)];
        }

        $accounts = [];
        for ($index = 0; $index < $thirdParties; $index++) {
            $accounts[] = ['document' => '52030162', 'name' => 'NURY ROMERO', 'account' => '45053000608', 'accountName' => 'BANCO AGRARIO', 'value' => 1000.0];
        }

        return new Disbursement(
            number: '13884',
            date: '11/11/2026',
            fiscalYear: '2026',
            paymentOrder: '14474',
            orderAmount: 100000.0 * $lineCount,
            withholdingsAmount: 2000.0 * $lineCount,
            amountToPay: 98000.0 * $lineCount,
            procurementPlan: '58',
            procurementMethod: 'CONTRATACION DIRECTA',
            budgetType: $budgetType,
            expenseType: 'ADQUISICIÓN DE BIENES Y SERVICIOS',
            sectorCode: '19',
            sectorName: 'SALUD Y PROTECCION SOCIAL',
            isContract: $isContract,
            contractNumber: 'CPS 165',
            contractType: 'PRESTACIÓN DE SERVICIOS',
            actNumber: '010',
            actDate: '01/02/2026',
            entityBankAccount: 'BANCO AGRARIO - AHORROS - 111006017',
            paymentMethod: 'TRANSFERENCIA',
            beneficiaryName: 'NURY ROMERO',
            beneficiaryDocument: '52030162',
            beneficiaryBankAccount: '45053000608',
            detail: 'Tercer pago CPS 165',
            withholdings: $withholdings,
            items: $items,
            accountingEntries: $entries,
            thirdPartyAccounts: $accounts,
            signatories: [new Signatory('ANA PÉREZ', 'ALCALDE MUNICIPAL'), new Signatory('LUIS GÓMEZ', 'SECRETARIO DE HACIENDA')],
            madeBy: 'Carlos Vega',
            isActive: $isActive,
        );
    }

    private function repositoryPath(string $path): string
    {
        return dirname(__DIR__, 4).'/'.$path;
    }
}
