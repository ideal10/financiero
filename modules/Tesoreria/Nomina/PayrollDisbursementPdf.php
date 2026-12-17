<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Nomina;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * Lays out the payroll disbursement voucher in the order of the legacy one:
 * its key data, the beneficiary and payment, the budget lines paid and the
 * signature cards.
 *
 *     $pdf = new PayrollDisbursementPdf($issuer, $disbursement, Branding::logoPath(), 'jdoe', '10.0.0.1', ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png']);
 *     $pdf->render()->Output('egreso_nomina.pdf', 'I');
 */
final class PayrollDisbursementPdf extends DocumentPdf
{
    /**
     * @param  array{N?: string, R?: string}  $watermarks  the voided and
     *                                                     reversed stamps,
     *                                                     laid faintly over
     *                                                     every page
     */
    public function __construct(
        Issuer $issuer,
        private readonly PayrollDisbursement $disbursement,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle($disbursement->title().' '.$disbursement->number);
        $this->SetSubject($disbursement->title());
    }

    public function render(): self
    {
        $this->AddPage();
        $this->keyData();
        $this->payment();
        $this->lines();
        $this->signatures($this->disbursement->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->disbursement->title();
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->disbursement->number,
            'Fecha' => $this->disbursement->date,
            'Vigencia' => $this->disbursement->fiscalYear,
        ];
    }

    protected function footerPeople(): array
    {
        return ['Hecho por: '.$this->disbursement->madeBy, ...parent::footerPeople()];
    }

    protected function decoratePage(): void
    {
        $watermark = match (true) {
            $this->disbursement->isVoided() => $this->watermarks['N'] ?? null,
            $this->disbursement->isReversed() => $this->watermarks['R'] ?? null,
            default => null,
        };

        if ($watermark !== null && is_file($watermark)) {
            $this->SetAlpha(0.35);
            $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    private function keyData(): void
    {
        $disbursement = $this->disbursement;

        $this->fieldRow([
            ['label' => 'Consecutivo', 'value' => $disbursement->number, 'labelWidth' => 24.0, 'valueWidth' => 18.0, 'align' => 'C'],
            ['label' => 'Fecha', 'value' => $disbursement->date, 'labelWidth' => 14.0, 'valueWidth' => 22.0, 'align' => 'C'],
            ['label' => 'No. CxP', 'value' => $disbursement->paymentOrder, 'labelWidth' => 18.0, 'valueWidth' => 18.0, 'align' => 'C'],
            ['label' => 'Total', 'value' => $this->money($disbursement->amount), 'labelWidth' => 16.0, 'valueWidth' => $this->contentWidth() - 130.0, 'align' => 'R'],
        ]);
        $this->Ln(2);
    }

    private function payment(): void
    {
        $disbursement = $this->disbursement;
        $width = $this->contentWidth();

        $this->sectionTitle('Información del pago');
        $this->fieldRow([
            ['label' => 'Beneficiario', 'value' => $disbursement->beneficiaryName, 'labelWidth' => 30.0, 'valueWidth' => $width - 90.0],
            ['label' => 'CC o NIT', 'value' => $disbursement->beneficiaryDocument, 'labelWidth' => 20.0, 'valueWidth' => 40.0, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Detalle', 'value' => $disbursement->detail, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0],
        ]);
        $this->fieldRow([
            ['label' => 'Medio de pago', 'value' => $disbursement->paymentMethod, 'labelWidth' => 30.0, 'valueWidth' => 35.0, 'align' => 'C'],
            ['label' => 'Forma de pago', 'value' => $disbursement->paymentForm, 'labelWidth' => 30.0, 'valueWidth' => $width - 95.0, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Banco', 'value' => $disbursement->bankName, 'labelWidth' => 30.0, 'valueWidth' => $width - 155.0],
            ['label' => 'No. cuenta', 'value' => $disbursement->bankAccount, 'labelWidth' => 20.0, 'valueWidth' => 35.0, 'align' => 'C'],
            ['label' => 'Cheque/transferencia', 'value' => $disbursement->checkNumber, 'labelWidth' => 36.0, 'valueWidth' => 34.0, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Son', 'value' => $disbursement->amountInWords, 'labelWidth' => 30.0, 'valueWidth' => $width - 30.0],
        ]);
        $this->Ln(2);
    }

    private function lines(): void
    {
        $amountWidth = 26.0;

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'Tipo', 'width' => 32.0, 'align' => 'L'],
                ['label' => 'CC/NIT', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Nombre', 'width' => $this->contentWidth() - 122.0 - $amountWidth, 'align' => 'L'],
                ['label' => 'Centro costo', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Cuenta presupuestal', 'width' => 34.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => 22.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => $amountWidth, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['type'],
                $line['document'],
                $line['name'],
                $line['costCenter'],
                $line['budgetAccount'],
                $line['source'],
                $this->money($line['value']),
            ], $this->disbursement->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($this->disbursement->amount)]],
            keepAfter: $this->signaturesHeight(count($this->disbursement->signatories)),
        );
    }
}
