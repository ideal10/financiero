<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The internal income (and transfer) settlement PDF, with the data of the
 * legacy liquidacion-transferencia-pdf.php view: the taxpayer, the payment
 * method, the total, the concept, the income lines and a box to sign and
 * stamp as received. An annulled or reversed settlement carries its
 * watermark, as before; other statuses print clean.
 *
 *     $pdf = new LiquidacionPdf($issuer, $settlement, 'Liquidación de ingresos internos', Branding::logoPath(), 'jdoe', '10.0.0.1', [
 *         LiquidacionDetail::ANNULLED => 'assets/img/anulado.png',
 *         LiquidacionDetail::REVERSED => 'assets/img/reversado.png',
 *     ]);
 *     $pdf->render()->Output('liquidacion.pdf', 'I');
 */
final class LiquidacionPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 35.0;

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  array<string, string>  $watermarks  status => image laid faintly over every page
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly LiquidacionDetail $settlement,
        private readonly string $documentTitle,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle($documentTitle.' '.$settlement->number);
        $this->SetSubject($documentTitle);
    }

    public function render(): self
    {
        $settlement = $this->settlement;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Contribuyente', 'value' => trim($settlement->thirdPartyName) !== '' ? $settlement->thirdPartyName : '-'],
            ['label' => 'C.C. o NIT', 'value' => $settlement->thirdParty !== '' ? $settlement->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Medio de pago', 'value' => $settlement->paymentMethod, 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Total', 'value' => $this->money($settlement->total), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $settlement->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ], $this->signaturesHeight(count($this->signatories)));
        $this->Ln(2);

        $this->sectionTitle('Detalle');
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 22.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [$line['code'], mb_strtoupper($line['name']), $this->money($line['value'])], $settlement->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($settlement->total)]],
            keepAfter: $this->signaturesHeight(count($this->signatories)),
        );
        $this->signatures($this->signatories, $this->signatories === [] ? 'RECIBIDO Y SELLO' : 'FIRMA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->documentTitle;
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->settlement->number,
            'Fecha' => $this->settlement->date,
            'Vigencia' => $this->settlement->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        $watermark = $this->watermarks[$this->settlement->status] ?? null;
        if ($watermark !== null && is_file($watermark)) {
            $this->SetAlpha(0.35);
            $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }
}
