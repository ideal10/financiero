<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The cash receipt PDF of the reflect screen, with the data of the legacy
 * teso-pdfrecaja01.php: the taxpayer and the value, the collection (type,
 * settlement, where the money went), the concept, the detail of incomes,
 * the total and the total in words. An annulled receipt carries its
 * watermark.
 *
 *     $pdf = new ReflectedReceiptPdf($issuer, $receipt, 'MIL PESOS M/CTE', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('recibo.pdf', 'I');
 */
final class ReflectedReceiptPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 35.0;

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page
     */
    public function __construct(
        Issuer $issuer,
        private readonly ReflectedReceipt $receipt,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Recibo de caja '.$receipt->number);
        $this->SetSubject('Recibo de caja');
    }

    public function render(): self
    {
        $receipt = $this->receipt;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Contribuyente', 'value' => trim($receipt->thirdPartyName) !== '' ? mb_convert_case($receipt->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $receipt->thirdParty !== '' ? $receipt->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $receipt->statusLabel !== '' ? $receipt->statusLabel : '-', 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Total', 'value' => $this->money($receipt->total()), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Recaudo', 'value' => $this->collection(), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => $receipt->collectionType === ReflectedReceipt::PROPERTY_TAX ? $receipt->settlementLabel() : 'No Liquidación', 'value' => $receipt->settlement, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Recaudado en', 'value' => $this->collectedIn(), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Cuenta', 'value' => $this->account(), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $receipt->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        if (trim($receipt->note) !== '') {
            $this->fieldRow([
                ['label' => 'Nota', 'value' => $receipt->note, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
            ]);
        }
        $this->fieldRow([
            ['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Detalle del recibo');
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 22.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (ReflectedReceiptLine $line): array => [$line->code, $line->name, $this->money($line->value)], $receipt->lines),
            ['label' => 'Total', 'values' => [$this->money($receipt->total())]],
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Recibo de caja';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->receipt->number,
            'Fecha' => $this->receipt->date,
            'Vigencia' => $this->receipt->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        foreach ($this->watermarks as $watermark) {
            if (is_file($watermark)) {
                $this->SetAlpha(0.35);
                $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
                $this->SetAlpha(1);
            }
        }
    }

    private function collection(): string
    {
        $receipt = $this->receipt;
        $label = $receipt->collectionTypeLabel();

        return $receipt->collectionType === ReflectedReceipt::PROPERTY_TAX ? $label.' - '.$receipt->propertyTaxKindLabel() : $label;
    }

    private function collectedIn(): string
    {
        if ($this->receipt->usesBridge()) {
            return 'CUENTA PUENTE';
        }

        return $this->receipt->mode === 'banco' ? 'BANCO' : 'CAJA';
    }

    private function account(): string
    {
        $receipt = $this->receipt;
        if ($receipt->usesBridge()) {
            return $receipt->bridgeAccount;
        }
        if ($receipt->mode === 'banco') {
            return $receipt->isBankListed ? trim($receipt->bankNumber.' '.($receipt->bankName ?? '')) : '-';
        }

        return $receipt->cashAccount !== '' ? $receipt->cashAccount : '-';
    }
}
