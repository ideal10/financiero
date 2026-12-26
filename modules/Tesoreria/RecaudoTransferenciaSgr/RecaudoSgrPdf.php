<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * The SGR transfer collection receipt, on the shared document layout. The
 * legacy teso-pdfrecaudostrans.php printed what the screen posted; this one
 * prints the saved collection: who paid it, its value in words, the income
 * lines, the discounts and the budget rows Ver shows, with the signers
 * of the Firmas pdf catalog or, without them, a "Recibido y sello" box. An annulled collection carries a watermark.
 *
 *     $pdf = new RecaudoSgrPdf($issuer, $collection, 'VEINTE MIL PESOS', Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('recaudo_sgr_7.pdf', 'I');
 */
final class RecaudoSgrPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 34.0;

    private const float CODE_WIDTH = 30.0;

    private const float LABEL_WIDTH = 30.0;

    /**
     * @param  string  $amountInWords  the total in words (conversor.php's convertir() and "Pesos")
     * @param  list<string>  $watermarks  images laid faintly over every page of an annulled collection
     * @param  list<Signatory>  $signatories  from "Firmas pdf"; without them the space to sign is left blank
     */
    public function __construct(
        Issuer $issuer,
        private readonly RecaudoSgrDetail $collection,
        private readonly string $amountInWords,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
        private readonly array $signatories = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Recaudo transferencia SGR '.$collection->number);
        $this->SetSubject('Recaudo transferencia SGR');
    }

    public function render(): self
    {
        $collection = $this->collection;
        $width = $this->contentWidth();
        $half = $width / 2;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Destino', 'value' => $collection->destinationLabel() !== '' ? $collection->destinationLabel() : '-', 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Centro de costo', 'value' => trim($collection->costCenter.' '.$collection->costCenterName), 'width' => 44.0],
            ['label' => 'Estado', 'value' => $collection->statusLabel(), 'width' => 26.0, 'align' => 'C'],
            ['label' => 'Valor', 'value' => $this->money($collection->total()), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Recibimos de', 'value' => $collection->thirdPartyName !== '' ? $collection->thirdPartyName : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half - self::LABEL_WIDTH],
            ['label' => 'C.C. o NIT', 'value' => $collection->thirdParty !== '' ? $collection->thirdParty : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Cuenta bancaria', 'value' => trim($collection->bank['number'].' '.$collection->bank['holder_name']), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half - self::LABEL_WIDTH],
            ['label' => 'Cuenta contable', 'value' => $collection->bank['account'] !== '' ? $collection->bank['account'] : '-', 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $half - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'Concepto', 'value' => $collection->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->fieldRow([
            ['label' => 'La suma de', 'value' => mb_strtoupper($this->amountInWords), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Ingresos');
        $this->table(
            [
                ['label' => 'Código', 'width' => self::CODE_WIDTH, 'align' => 'C'],
                ['label' => 'Fuente de recurso', 'width' => $width - self::CODE_WIDTH - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [$line['code'], $line['name'], $this->money($line['value'])], $collection->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($collection->total())]],
        );

        if ($collection->discounts !== []) {
            $this->Ln(2);
            $this->sectionTitle('Retención ingresos propios');
            $this->table(
                [
                    ['label' => 'Retención', 'width' => self::CODE_WIDTH, 'align' => 'C'],
                    ['label' => 'Nombre', 'width' => $width - self::CODE_WIDTH - self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $row): array => [$row['code'], $row['name'], $this->money($row['value'])], $collection->discounts),
                ['label' => 'TOTAL', 'values' => [$this->money($collection->discountsTotal())]],
            );
        }

        if ($collection->budget !== []) {
            $this->Ln(2);
            $this->sectionTitle('Afectación presupuestal');
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => self::CODE_WIDTH, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => $width - self::CODE_WIDTH - self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $row): array => [$row['account'], $row['name'], $this->money($row['value'])], $collection->budget),
                ['label' => 'TOTAL', 'values' => [$this->money($collection->budgetTotal())]],
            );
        }

        $this->signatures($this->signatories, $this->signatories === [] ? 'RECIBIDO Y SELLO' : 'FIRMA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Recaudo transferencia SGR';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->collection->number,
            'Fecha' => self::displayDate($this->collection->date),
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

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
