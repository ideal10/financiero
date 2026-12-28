<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * A report or search listing on landscape Letter pages, in the shared
 * document layout: the entity, the title and up to three header fields on
 * top, optional summary boxes (the filters), then one table whose header
 * repeats on every page, with its group and subtotal rows (see
 * DocumentPdf::table()) and the totals kept with the last row.
 *
 * A column without width shares what the others leave.
 *
 *     $pdf = new ListingPdf($issuer, 'Auxiliar por cuenta', ['Desde' => '01/01/2026', 'Hasta' => '31/03/2026'], $columns, $rows, totals: $totals, logoPath: Branding::logoPath(), printedBy: 'jdoe');
 *     $pdf->render()->Output('auxiliar_cuenta.pdf', 'I');
 */
final class ListingPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    /** @var list<array{label: string, width: float, align: string}> */
    private readonly array $sizedColumns;

    /** @var list<list<string>|array{cells: list<string>, kind: string}> */
    private readonly array $listingRows;

    /** @var array{label: string, values: list<string>}|null */
    private readonly ?array $listingTotals;

    /** @var list<array{label: string, value: string, width?: float, align?: string, emphasis?: bool}> */
    private readonly array $listingSummary;

    /** @var array<string, string> */
    private readonly array $listingFields;

    private readonly string $listingTitle;

    private readonly float $listingFontSize;

    /**
     * @param  array<string, string>  $fields  the header panel, label => value (three fit)
     * @param  list<array{label: string, width?: float, align?: string}>  $columns
     * @param  list<list<string>|array{cells: list<string>, kind: string}>  $rows
     * @param  array{label: string, values: list<string>}|null  $totals  values under the last columns
     * @param  list<array{label: string, value: string, width?: float, align?: string, emphasis?: bool}>  $summary  boxes over the table
     * @param  string|null  $blankSignature  the band of a card to sign by hand at the end (e.g. 'ELABORÓ'); null, no card
     */
    public function __construct(
        Issuer $issuer,
        string $title,
        array $fields,
        array $columns,
        array $rows,
        ?array $totals = null,
        array $summary = [],
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $printedAt = '',
        float $fontSize = 7.0,
        private readonly ?string $blankSignature = null,
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->listingTitle = $title;
        $this->listingFields = $fields;
        $this->listingRows = $rows;
        $this->listingTotals = $totals;
        $this->listingSummary = $summary;
        $this->listingFontSize = $fontSize;
        $this->SetTitle($title);
        $this->SetSubject($title);

        $fixed = array_sum(array_map(fn (array $column): float => $column['width'] ?? 0.0, $columns));
        $flexible = count(array_filter($columns, fn (array $column): bool => ! isset($column['width'])));
        $share = $flexible > 0 ? max(10.0, ($this->contentWidth() - $fixed) / $flexible) : 0.0;
        $this->sizedColumns = array_map(fn (array $column): array => [
            'label' => $column['label'],
            'width' => $column['width'] ?? $share,
            'align' => $column['align'] ?? 'L',
        ], array_values($columns));
    }

    public function render(): self
    {
        $this->AddPage();
        if ($this->listingSummary !== []) {
            $this->summaryBoxes($this->listingSummary);
        }
        $this->table($this->sizedColumns, $this->listingRows, $this->listingTotals, $this->listingFontSize, $this->blankSignature === null ? 0.0 : $this->signaturesHeight(1));
        if ($this->blankSignature !== null) {
            $this->signatures([], $this->blankSignature);
        }

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->listingTitle;
    }

    protected function headerFields(): array
    {
        return $this->listingFields;
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([
            ...parent::footerPeople(),
            $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '',
        ]));
    }
}
