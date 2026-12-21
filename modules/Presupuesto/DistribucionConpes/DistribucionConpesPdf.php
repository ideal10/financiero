<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * El PDF de una distribución CONPES (nuevo: la legacy no tenía): número,
 * fecha, vigencia, estado, detalle, las líneas con tipo de movimiento,
 * ingreso, tercero, centro de costo y valor, y el comprobante tipo 24, sobre
 * el diseño compartido de documentos. Un documento anulado lleva marca de
 * agua.
 */
final class DistribucionConpesPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 30.0;

    private const float LABEL_WIDTH = 20.0;

    /**
     * @param  list<string>  $watermarks  imágenes que se ponen tenues sobre cada página de un documento anulado
     */
    public function __construct(
        Issuer $issuer,
        private readonly DistribucionConpesDetail $document,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Distribución CONPES '.$document->number);
        $this->SetSubject('Presupuesto');
    }

    public function render(): self
    {
        $document = $this->document;
        $width = $this->contentWidth();

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Estado', 'value' => $document->statusLabel(), 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Valor total', 'value' => $this->money($document->total()), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->fieldRow([
            ['label' => 'Detalle', 'value' => $document->concept, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $width - self::LABEL_WIDTH],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Detalle CONPES');
        $this->table(
            [
                ['label' => 'Tipo', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Ingreso', 'width' => $width - 104.0 - self::AMOUNT_WIDTH, 'align' => 'L'],
                ['label' => 'Tercero', 'width' => 92.0, 'align' => 'L'],
                ['label' => 'CC', 'width' => 12.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ],
            array_map(fn (array $line): array => [
                $line['movement_label'],
                trim($line['income'].' - '.$line['income_name'], ' -'),
                trim($line['third_party'].' - '.$line['third_party_name'], ' -'),
                $line['cost_center'],
                $this->money($line['value']),
            ], $document->lines),
            ['label' => 'TOTAL', 'values' => [$this->money($document->total())]],
        );

        if ($document->entries !== []) {
            $this->Ln(2);
            $this->sectionTitle('Comprobante contable');
            $this->table(
                [
                    ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => $width - 60.0 - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                    ['label' => 'Tercero', 'width' => 24.0, 'align' => 'L'],
                    ['label' => 'CC', 'width' => 12.0, 'align' => 'C'],
                    ['label' => 'Débito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                    ['label' => 'Crédito', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
                ],
                array_map(fn (array $entry): array => [
                    $entry['account'], $entry['name'], $entry['third_party'], $entry['cost_center'], $this->money($entry['debit']), $this->money($entry['credit']),
                ], $document->entries),
                ['label' => 'TOTAL', 'values' => [$this->money(array_sum(array_column($document->entries, 'debit'))), $this->money(array_sum(array_column($document->entries, 'credit')))]],
            );
        }

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Distribución CONPES';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->document->number,
            'Fecha' => self::displayDate($this->document->date),
            'Vigencia' => $this->document->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->document->isActive()) {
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
