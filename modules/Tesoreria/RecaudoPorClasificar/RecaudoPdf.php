<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The unclassified collection receipt PDF, with the data of the legacy
 * teso-pdfsinidentificar.php and teso-sinidentificarpdf.php (which printed
 * the lines on the screen at the time, the first ten at most in one of
 * them): the taxpayer, the bank account, the concept, every line, the total
 * and the amount in words, with the signers of the Firmas
 * pdf catalog, or room to sign and stamp as received. A
 * collection that is not active carries a watermark.
 *
 *     $pdf = new RecaudoPdf($issuer, $detail, 'MIL PESOS M/CTE', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('recaudo.pdf', 'I');
 */
final class RecaudoPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 35.0;

    private const float LABEL_WIDTH = 28.0;

    /**
     * @param  list<string>  $watermarks  images laid faintly over every page of a collection that is not active
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly RecaudoDetail $collection,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Recaudo por clasificar '.$collection->number);
        $this->SetSubject('Recaudo por clasificar');
    }

    public function render(): self
    {
        $collection = $this->collection;
        $width = $this->contentWidth();
        $half = ($width - 2 * self::LABEL_WIDTH) / 2;
        $total = (float) $collection->total();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Contribuyente', 'value' => trim($collection->thirdPartyName) !== '' ? mb_convert_case($collection->thirdPartyName, MB_CASE_TITLE) : '-'],
            ['label' => 'C.C. o NIT', 'value' => $collection->thirdParty !== '' ? $collection->thirdParty : '-', 'width' => 40.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => $collection->statusLabel(), 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($total), 'width' => 45.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $collection->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Cuenta', 'value' => $collection->bankAccountNumber, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
            ['label' => 'Banco', 'value' => mb_strtoupper($collection->bankName), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half],
        ]);
        $this->fieldRow([
            ['label' => 'Son', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ], $this->signaturesHeight(count($this->signatories)));
        $this->Ln(2);

        $this->sectionTitle('Detalle del recaudo');
        $this->table(
            [
                ['label' => 'Código', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 22.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [$line['code'], $line['name'], $this->money((float) $line['value'])], $collection->lines),
            ['label' => 'Total', 'values' => [$this->money($total)]],
            keepAfter: $this->signaturesHeight(count($this->signatories)),
        );
        $this->signatures($this->signatories, $this->signatories === [] ? 'RECIBIDO Y SELLO' : 'FIRMA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Recaudo por clasificar';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->collection->number,
            'Fecha' => $this->collection->date,
            'Vigencia' => $this->collection->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->collection->isActive()) {
            return;
        }
        foreach ($this->watermarks as $watermark) {
            if (is_file($watermark)) {
                $this->SetAlpha(0.35);
                $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
                $this->SetAlpha(1);
            }
        }
    }
}
