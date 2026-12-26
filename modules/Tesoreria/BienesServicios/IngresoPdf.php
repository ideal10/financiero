<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The goods and services receipt PDF, with the data of the legacy
 * teso-pdfIngresoBienesServicios.php: the taxpayer and the bank account, the
 * concept, the settlement and how it was collected, the value, the
 * withholdings, the VAT and the net value in words, and the withholdings
 * saved with the receipt.
 *
 *     $pdf = new IngresoPdf($issuer, $receipt, 'MIL PESOS M/CTE', Branding::logoPath(), 'jdoe', '10.0.0.1');
 *     $pdf->render()->Output('ingreso.pdf', 'I');
 */
final class IngresoPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 32.0;

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly IngresoDetail $receipt,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Ingreso bienes y servicios '.$receipt->number);
        $this->SetSubject('Ingreso bienes y servicios');
    }

    public function render(): self
    {
        $receipt = $this->receipt;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Beneficiario', 'value' => trim($receipt->thirdPartyName) !== '' ? mb_convert_case($receipt->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $receipt->thirdParty !== '' ? $receipt->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Neto a pagar', 'value' => $this->money($receipt->netValue), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => ucfirst(mb_strtolower($receipt->concept)), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'No. liquidación', 'value' => $receipt->settlement, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Forma de pago', 'value' => mb_strtoupper($receipt->mode()), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Banco', 'value' => mb_strtoupper($receipt->bankAccountNumber), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'No. cuenta', 'value' => $receipt->bankAccount, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Cta. beneficiario', 'value' => trim($receipt->bankAccountLabel), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $third = ($width - 3 * self::LABEL_WIDTH) / 3;
        $this->fieldRow([
            ['label' => 'Valor pago', 'value' => $this->money($receipt->value), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $third, 'align' => 'R'],
            ['label' => 'Retenciones', 'value' => $this->money($receipt->withheld), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $third, 'align' => 'R'],
            ['label' => 'IVA', 'value' => $this->money($receipt->vatTotal), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $third, 'align' => 'R'],
        ]);
        $this->fieldRow([
            ['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Retenciones');
        $this->table(
            [
                ['label' => 'Código', 'width' => 18.0, 'align' => 'C'],
                ['label' => 'Retención', 'width' => $width - 18.0 - 25.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Porcentaje', 'width' => 25.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $withholding): array => [
                $withholding['code'],
                $withholding['name'],
                $withholding['percentage'].'%',
                $this->money($withholding['value']),
            ], $receipt->withholdings),
        );

        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Ingreso bienes y servicios';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->receipt->number,
            'Fecha' => $this->receipt->date,
            'Vigencia' => $this->receipt->fiscalYear,
        ];
    }
}
