<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The PDF of a stored accounting voucher, in the interface palette: its
 * number, date and status in the header panel; its type and concept; and
 * its lines with the account, third party and cost center names, under the
 * debit and credit totals.
 *
 *     $pdf = new ComprobantePdf($issuer, $export, 'Ana Pérez', Branding::logoPath(), 'ana', '10.0.0.1');
 *     $pdf->render()->Output($export->fileName().'.pdf', 'I');
 */
final class ComprobantePdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 32.0;

    /**
     * @param  string  $madeBy  the name of the user who printed it
     */
    public function __construct(
        Issuer $issuer,
        private readonly ComprobanteExport $export,
        private readonly string $madeBy = '',
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Comprobante contable');
        $this->SetSubject('Contabilidad');
    }

    public function render(): self
    {
        $export = $this->export;
        $this->AddPage();

        $width = $this->contentWidth();
        $this->fieldRow([['label' => 'Tipo', 'value' => $export->header->type.' - '.$export->typeName, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]]);
        $this->fieldRow([['label' => 'Concepto', 'value' => $export->header->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH]]);
        $this->Ln(3);

        $this->sectionTitle('Detalle comprobante contable');
        $this->table(
            [
                ['label' => 'Cuenta', 'width' => 44.0, 'align' => 'L'],
                ['label' => 'Tercero', 'width' => 44.0, 'align' => 'L'],
                ['label' => 'CC', 'width' => 10.0, 'align' => 'C'],
                ['label' => 'Detalle', 'width' => $width - 146.0, 'align' => 'L'],
                ['label' => 'Débito', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Crédito', 'width' => 24.0, 'align' => 'R'],
            ],
            array_map(fn (ComprobanteLine $line): array => [
                self::codeAndName($line->account, $line->accountName),
                self::codeAndName($line->thirdParty, $line->thirdPartyName),
                $line->costCenter,
                $line->detail,
                $this->money((float) $line->debit),
                $this->money((float) $line->credit),
            ], $export->lines),
            ['label' => 'Total', 'values' => [$this->money($export->totalDebit()), $this->money($export->totalCredit())]],
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Comprobante contable';
    }

    protected function headerFields(): array
    {
        return [
            'Número' => $this->export->header->number,
            'Fecha' => $this->export->displayDate(),
            'Estado' => $this->export->statusLabel(),
        ];
    }

    protected function footerPeople(): array
    {
        return [...($this->madeBy !== '' ? ['Hecho por: '.$this->madeBy] : []), ...parent::footerPeople()];
    }

    private static function codeAndName(string $code, ?string $name): string
    {
        return $name === null || trim($name) === '' ? $code : $code.' - '.trim($name);
    }
}
