<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Nomina;

use App\Pdf\Signatory;
use App\Pdf\Issuer;
use Modules\Tesoreria\Nomina\PayrollDisbursement;
use Modules\Tesoreria\Nomina\PayrollDisbursementPdf;
use PHPUnit\Framework\TestCase;

final class PayrollDisbursementPdfTest extends TestCase
{
    public function test_an_employee_voucher_fits_one_page(): void
    {
        $pdf = $this->pdf($this->disbursement(3));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_a_long_social_security_form_flows_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->disbursement(60, PayrollDisbursement::SOCIAL_SECURITY));

        $pdf->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
    }

    public function test_it_stamps_voided_and_reversed_vouchers(): void
    {
        $watermarks = ['N' => $this->repositoryPath('assets/img/anulado.png'), 'R' => $this->repositoryPath('assets/img/reversado.png')];

        foreach (['N', 'R'] as $status) {
            $pdf = new PayrollDisbursementPdf(new Issuer('Municipio', '1'), $this->disbursement(2, status: $status), null, 'jdoe', '10.0.0.1', $watermarks);

            $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
        }
    }

    public function test_it_renders_an_empty_voucher(): void
    {
        $pdf = new PayrollDisbursementPdf(new Issuer('', ''), new PayrollDisbursement(0, '', '', '', 0.0), '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(PayrollDisbursement $disbursement): PayrollDisbursementPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new PayrollDisbursementPdf($issuer, $disbursement, null, 'jdoe', '10.0.0.1');
    }

    private function disbursement(int $lineCount, int $kind = PayrollDisbursement::EMPLOYEES, string $status = 'S'): PayrollDisbursement
    {
        $lines = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $lines[] = [
                'type' => 'BONIFICACION ESPECIAL DE RECREACION',
                'document' => '51737357',
                'name' => 'GILMA BRIGIDA YARA ROMERO',
                'costCenter' => '01',
                'budgetAccount' => '2.1.1.01.03.001.03',
                'source' => '1.2.4.3.04',
                'value' => 100000.0,
            ];
        }

        return new PayrollDisbursement(
            kind: $kind,
            number: '1169',
            date: '23/11/2026',
            fiscalYear: '2026',
            amount: 100000.0 * $lineCount,
            amountInWords: 'CIEN MIL',
            paymentOrder: '418',
            beneficiaryName: 'GILMA BRIGIDA YARA ROMERO',
            beneficiaryDocument: '51737357',
            detail: 'Reconocimiento y pago de vacaciones',
            paymentMethod: 'CSF',
            paymentForm: 'transferencia',
            bankName: 'BANCO AGRARIO DE COLOMBIA',
            bankAccount: '085200004225',
            lines: $lines,
            signatories: [
                new Signatory('YIMY RONEY HEREDIA ACHAGUA', 'SECRETARIO DE HACIENDA'),
                new Signatory('ESNEIDER FABIAN MARULANDA LOPEZ', 'ALCALDE'),
                new Signatory('GILMA BRIGIDA YARA ROMERO', 'CC/NIT: 51737357'),
            ],
            madeBy: 'Carlos Vega',
            status: $status,
        );
    }

    private function repositoryPath(string $path): string
    {
        return dirname(__DIR__, 5).'/'.$path;
    }
}
