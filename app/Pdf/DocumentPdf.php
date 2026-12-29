<?php

declare(strict_types=1);

namespace App\Pdf;

use TCPDF;

/**
 * The shared layout of the redesigned documents, on a Letter page in the
 * interface palette: a header with the logo, the entity, the document title
 * and a panel of document fields; a footer with the entity's contact
 * details, who printed it and the page number; and the building blocks the
 * documents compose (section titles, summary boxes, labelled fields, tables
 * whose header repeats on every page and signature cards).
 */
abstract class DocumentPdf extends TCPDF
{
    protected const float MARGIN = 10.0;

    protected const float CONTENT_TOP = 42.0;

    protected const float TOTALS_HEIGHT = 6.0;

    /** 'P' for portrait, 'L' for landscape (wide listings). */
    protected const string ORIENTATION = 'P';

    private const float PANEL_WIDTH = 54.0;

    /** The size of a signature card; a document may print larger ones. */
    protected const float SIGNATURE_WIDTH = 85.0;

    protected const float SIGNATURE_HEIGHT = 26.0;

    /** Whether the signature cards always sit at the foot of the last page. */
    protected const bool SIGNATURES_AT_FOOT = false;

    /** The band behind the document title, which tells apart documents easily mistaken for one another; null prints none. */
    protected const ?array TITLE_BAND = null;

    protected const array TITLE_TEXT = Palette::WHITE;

    private const float SIGNATURE_GAP = 10.0;

    private const float SIGNATURE_ROW_GAP = 4.0;

    private const float SIGNATURE_TOP_GAP = 3.0;

    private const int SIGNATURES_PER_ROW = 2;

    public function __construct(
        private readonly Issuer $issuer,
        private readonly ?string $logoPath = null,
        private readonly string $printedBy = '',
        private readonly string $ipAddress = '',
    ) {
        parent::__construct(static::ORIENTATION, 'mm', 'LETTER', true, 'UTF-8', false);

        $this->SetCreator('IDEAL.10');
        $this->SetAuthor($issuer->name);
        $this->SetMargins(self::MARGIN, self::CONTENT_TOP, self::MARGIN);
        $this->SetFooterMargin(16);
        $this->SetAutoPageBreak(true, 21);
        $this->setCellPaddings(1.5, 0.5, 1.5, 0.5);
        $this->SetLineWidth(0.2);
    }

    /**
     * The title printed in the header, e.g. "CERTIFICADO DE DISPONIBILIDAD
     * PRESUPUESTAL".
     */
    abstract protected function documentTitle(): string;

    /**
     * The fields of the header panel, label => value (three fit).
     *
     * @return array<string, string>
     */
    abstract protected function headerFields(): array;

    /**
     * The people listed at the bottom left of the footer.
     *
     * @return list<string>
     */
    protected function footerPeople(): array
    {
        return array_values(array_filter([
            $this->printedBy !== '' ? 'Impreso por: '.$this->printedBy : '',
            $this->ipAddress !== '' ? 'IP: '.$this->ipAddress : '',
        ]));
    }

    /**
     * Drawn on every page over its content, before the footer (e.g. a
     * translucent watermark).
     */
    protected function decoratePage(): void
    {
    }

    public function Header(): void
    {
        $width = $this->contentWidth();
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->RoundedRect(self::MARGIN, 10, $width, 27, 2, '1111', 'D');
        $this->Line(42, 12, 42, 35);

        if ($this->logoPath !== null && is_file($this->logoPath)) {
            $this->Image($this->logoPath, 14, 12.5, 24, 22, '', '', '', true, 300, '', false, false, 0, 'CM');
        }

        $panelX = self::MARGIN + $width - 2 - self::PANEL_WIDTH;
        $titleWidth = $panelX - 2 - 44;

        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 12);
        IssuerHeading::print($this, $this->issuer, 44, 12.5, $titleWidth, 7);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 9);
        $this->SetXY(44, 19.5);
        $this->Cell($titleWidth, 5, 'NIT: '.$this->issuer->taxId, 0, 0, 'C');

        if (static::TITLE_BAND !== null) {
            $this->SetFillColor(...static::TITLE_BAND);
            $this->RoundedRect(44, 27, $titleWidth, 7, 1.5, '1111', 'F');
        }
        $this->SetTextColor(...(static::TITLE_BAND !== null ? static::TITLE_TEXT : Palette::HEADER_TEXT));
        $this->SetFont('helvetica', 'B', 10.5);
        $this->SetXY(44, 27);
        $this->Cell($titleWidth, 7, mb_strtoupper($this->documentTitle()), 0, 0, 'C', false, '', 1);

        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect($panelX, 12, self::PANEL_WIDTH, 23, 1.5, '1111', 'F');

        $y = 13.5;
        foreach ($this->headerFields() as $label => $value) {
            $this->SetXY($panelX + 2, $y);
            $this->SetTextColor(...Palette::HEADER_TEXT);
            $this->SetFont('helvetica', 'B', 7.5);
            $this->Cell(18, 6.5, mb_strtoupper($label), 0, 0, 'L');
            $this->SetTextColor(...Palette::TEXT);
            $this->SetFont('helvetica', 'B', 9.5);
            $this->Cell(self::PANEL_WIDTH - 22, 6.5, $value, 0, 0, 'R', false, '', 1);
            $y += 6.7;
        }
    }

    /**
     * The entity's contact details over a row with who printed the document
     * and from where, the software vendor and the page number.
     */
    public function Footer(): void
    {
        $this->decoratePage();

        $width = $this->contentWidth();
        $y = $this->getPageHeight() - 16;

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->Line(self::MARGIN, $y, self::MARGIN + $width, $y);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 6.5);
        $this->SetXY(self::MARGIN, $y + 1.5);
        $this->Cell($width, 4, implode('   ·   ', $this->issuer->contactLines()), 0, 0, 'C', false, '', 1);

        $third = $width / 3;

        $this->SetFont('helvetica', '', 7);
        $this->SetXY(self::MARGIN, $y + 6);
        $this->Cell($third, 5, implode('   ·   ', $this->footerPeople()), 0, 0, 'L', false, '', 1);

        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 7);
        $this->Cell($third, 5, 'IDEAL.10 S.A.S', 0, 0, 'C');

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 7);
        $this->Cell($third, 5, $this->getAliasRightShift().'Página '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, 0, 'R');
    }

    /**
     * A section title, moved to the next page with what follows it when
     * less than $following (e.g. a table header and its first row) fits
     * after it.
     */
    protected function sectionTitle(string $title, float $following = 22.0): void
    {
        $this->keepSpace(5 + 0.5 + $following);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 9);
        $this->Cell(0, 5, $title, 0, 1, 'L');
        $this->Ln(0.5);
    }

    /**
     * A row of labelled boxes; a box without width shares what the others
     * leave.
     *
     * @param  list<array{label: string, value: string, width?: float, align?: string, emphasis?: bool}>  $boxes
     */
    protected function summaryBoxes(array $boxes): void
    {
        $gap = 2.0;
        $fixed = array_sum(array_map(fn (array $box): float => $box['width'] ?? 0.0, $boxes));
        $flexible = count(array_filter($boxes, fn (array $box): bool => ! isset($box['width'])));
        $flexibleWidth = $flexible > 0 ? ($this->contentWidth() - $fixed - (count($boxes) - 1) * $gap) / $flexible : 0.0;

        $this->SetFont('helvetica', '', 8.5);
        $height = 11.0;
        foreach ($boxes as $box) {
            if (! ($box['emphasis'] ?? false)) {
                $lines = max(1, $this->getNumLines($box['value'], ($box['width'] ?? $flexibleWidth) - 2));
                $height = max($height, 7.0 + $lines * 3.6);
            }
        }

        $this->keepSpace($height);
        $top = $this->GetY();
        $x = self::MARGIN;
        foreach ($boxes as $box) {
            $width = $box['width'] ?? $flexibleWidth;
            $this->summaryBox($x, $top, $width, $height, $box['label'], $box['value'], $box['align'] ?? 'L', $box['emphasis'] ?? false);
            $x += $width + $gap;
        }

        $this->SetXY(self::MARGIN, $top + $height + 2.5);
    }

    private function summaryBox(float $x, float $y, float $width, float $height, string $label, string $value, string $align, bool $emphasis): void
    {
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->RoundedRect($x, $y, $width, $height, 1.5, '1111', 'D');

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', 'B', 6.5);
        $this->SetXY($x + 1, $y + 1);
        $this->Cell($width - 2, 3.5, mb_strtoupper($label), 0, 0, $align);

        $this->SetTextColor(...($emphasis ? Palette::HEADER_TEXT : Palette::TEXT));
        $this->SetFont('helvetica', $emphasis ? 'B' : '', $emphasis ? 10 : 8.5);
        $this->SetXY($x + 1, $y + 4.5);
        $this->MultiCell($width - 2, $height - 5, $value, 0, $align, false, 1, null, null, true, 0, false, true, $height - 5, $emphasis ? 'M' : 'T');
    }

    /**
     * A row of label/value cells: the labels on the pastel fill, the values
     * on white, all of the row's height.
     *
     * @param  list<array{label: string, value: string, labelWidth: float, valueWidth: float, align?: string}>  $fields
     * @param  float  $keepAfter  height that must fit after the row on the
     *                            same page (e.g. signaturesHeight() for the
     *                            last row before the signatures)
     */
    protected function fieldRow(array $fields, float $keepAfter = 0.0): void
    {
        $this->SetFont('helvetica', '', 7.5);
        $lines = 1;
        foreach ($fields as $field) {
            $lines = max($lines, $this->getNumLines($field['value'], $field['valueWidth']));
            $this->SetFont('helvetica', 'B', 7);
            $lines = max($lines, $this->getNumLines(mb_strtoupper($field['label']), $field['labelWidth']));
            $this->SetFont('helvetica', '', 7.5);
        }
        $height = max(5.0, $this->linesHeight($lines, 7.5));
        $this->keepSpace($height + $keepAfter);

        $this->SetDrawColor(...Palette::BORDER);
        foreach ($fields as $field) {
            $this->SetFillColor(...Palette::STRIPE);
            $this->SetTextColor(...Palette::HEADER_TEXT);
            $this->SetFont('helvetica', 'B', 7);
            $this->MultiCell($field['labelWidth'], $height, mb_strtoupper($field['label']), 1, 'L', true, 0, null, null, true, 0, false, true, $height, 'M');

            $this->SetFillColor(...Palette::WHITE);
            $this->SetTextColor(...Palette::TEXT);
            $this->SetFont('helvetica', '', 7.5);
            $this->MultiCell($field['valueWidth'], $height, $field['value'], 1, $field['align'] ?? 'L', true, 0, null, null, true, 0, false, true, $height, 'M');
        }
        $this->Ln();
    }

    /**
     * A labelled row of options with the chosen one(s) marked, e.g. the
     * budget type: Funcionamiento, Inversión ✓, Fun/Inv.
     *
     * @param  array<string, bool>  $options  label => chosen
     */
    protected function optionRow(string $label, float $labelWidth, array $options): void
    {
        $this->keepSpace(5.0);
        $optionWidth = ($this->contentWidth() - $labelWidth) / max(1, count($options));

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::STRIPE);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 7);
        $this->Cell($labelWidth, 5, mb_strtoupper($label), 1, 0, 'L', true, '', 1);

        foreach ($options as $option => $chosen) {
            $this->SetFillColor(...($chosen ? Palette::HEADER_FILL : Palette::WHITE));
            $this->SetTextColor(...($chosen ? Palette::HEADER_TEXT : Palette::MUTED));
            $this->SetFont('helvetica', $chosen ? 'B' : '', 7.5);
            $this->Cell($optionWidth, 5, ($chosen ? 'X  ' : '').mb_strtoupper($option), 1, 0, 'C', true, '', 1);
        }
        $this->Ln();
    }

    /**
     * A table whose header repeats on every page it spans and whose totals
     * row (when given) stays with the last row. The totals' values go under
     * the last columns, one each.
     *
     * A row is its cells, one per column, or `['cells' => ..., 'kind' => ...]`
     * to style it as a listing does: `group` (a band over the rows that
     * follow, across the whole table when it has a single cell; the stripes
     * start again under it), `subtotal` (bold, on the pastel fill), `bold`
     * (a striped row in bold, e.g. a Mayor account) or `muted` (grey text,
     * e.g. an annulled document).
     *
     * @param  list<array{label: string, width: float, align: string}>  $columns
     * @param  list<list<string>|array{cells: list<string>, kind: string}>  $rows
     * @param  array{label: string, values: list<string>}|null  $totals
     * @param  float  $keepAfter  height that must fit after the last row and
     *                            the totals on the same page (e.g.
     *                            signaturesHeight() for the table before the
     *                            signatures, so they never sit alone on a page)
     */
    protected function table(array $columns, array $rows, ?array $totals = null, float $fontSize = 7.5, float $keepAfter = 0.0): void
    {
        $totalsHeight = $totals !== null ? self::TOTALS_HEIGHT : 0.0;
        $this->keepSpace(6 + 6 + $totalsHeight + ($rows === [] ? $keepAfter : 0.0));
        $this->tableHeader($columns, $fontSize);

        $lastIndex = count($rows) - 1;
        $stripe = 0;
        foreach ($rows as $index => $row) {
            $kind = isset($row['cells']) ? (string) ($row['kind'] ?? '') : '';
            $cells = isset($row['cells']) ? $row['cells'] : $row;
            $keepWith = $index === $lastIndex ? $totalsHeight + $keepAfter : 0.0;
            if ($kind === 'group') {
                $stripe = 0;
                $keepWith = max($keepWith, 5.0);
            }
            $this->tableRow($columns, array_values($cells), in_array($kind, ['', 'muted', 'bold'], true) ? $stripe++ % 2 === 1 : false, $keepWith, $fontSize, $kind);
        }

        if ($totals !== null) {
            $this->keepSpace(self::TOTALS_HEIGHT + $keepAfter);
            $valueColumns = array_slice($columns, -count($totals['values']));
            $labelWidth = array_sum(array_column($columns, 'width')) - array_sum(array_column($valueColumns, 'width'));

            $this->SetDrawColor(...Palette::BORDER);
            $this->SetFillColor(...Palette::HEADER_FILL);
            $this->SetTextColor(...Palette::HEADER_TEXT);
            $this->SetFont('helvetica', 'B', 8);
            $this->Cell($labelWidth, self::TOTALS_HEIGHT, $totals['label'], 1, 0, 'R', true);
            foreach ($totals['values'] as $position => $value) {
                $this->Cell($valueColumns[$position]['width'], self::TOTALS_HEIGHT, $value, 1, 0, 'R', true, '', 1);
            }
            $this->Ln();
        }
        $this->Ln(2.5);
    }

    /**
     * @param  list<array{label: string, width: float, align: string}>  $columns
     */
    private function tableHeader(array $columns, float $fontSize): void
    {
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $headerFontSize = min(7.5, $fontSize + 0.5);
        $this->SetFont('helvetica', 'B', $headerFontSize);

        $lines = 1;
        foreach ($columns as $column) {
            $lines = max($lines, $this->getNumLines($column['label'], $column['width']));
        }
        $height = max(6.0, $this->linesHeight($lines, $headerFontSize));

        foreach ($columns as $column) {
            $this->MultiCell($column['width'], $height, $column['label'], 1, 'C', true, 0, null, null, true, 0, false, true, $height, 'M');
        }
        $this->Ln();
    }

    /**
     * @param  list<array{label: string, width: float, align: string}>  $columns
     * @param  list<string>  $cells
     */
    private function tableRow(array $columns, array $cells, bool $striped, float $keepWith, float $fontSize, string $kind = ''): void
    {
        $bold = $kind === 'group' || $kind === 'subtotal';
        $font = $bold || $kind === 'bold' ? 'B' : '';
        $this->SetFont('helvetica', $font, $fontSize);

        $cellColumns = $kind === 'group' && count($cells) === 1
            ? [['label' => '', 'width' => array_sum(array_column($columns, 'width')), 'align' => 'L']]
            : $columns;

        $lines = 1;
        foreach ($cellColumns as $position => $column) {
            $lines = max($lines, $this->getNumLines($cells[$position] ?? '', $column['width']));
        }
        $height = max(5.0, $this->linesHeight($lines, $fontSize));

        if ($this->GetY() + $height + $keepWith > $this->pageBottom()) {
            $this->AddPage();
            $this->tableHeader($columns, $fontSize);
            $this->SetFont('helvetica', $font, $fontSize);
        }

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...match (true) {
            $bold => Palette::HEADER_FILL,
            $striped => Palette::STRIPE,
            default => Palette::WHITE,
        });
        $this->SetTextColor(...match ($kind) {
            'group', 'subtotal' => Palette::HEADER_TEXT,
            'muted' => Palette::MUTED,
            default => Palette::TEXT,
        });

        foreach ($cellColumns as $position => $column) {
            $this->MultiCell($column['width'], $height, $cells[$position] ?? '', 1, $column['align'], true, 0, null, null, true, 0, false, true, $height, 'M');
        }
        $this->Ln();
    }

    /**
     * The height signatures() needs for $count signers, with the gap above
     * the cards and the space a table leaves after itself: what the content
     * before them must keep after it so they are not left alone on a page.
     */
    protected function signaturesHeight(int $count): float
    {
        $rows = (int) ceil(max(1, $count) / self::SIGNATURES_PER_ROW);

        return 2.5 + self::SIGNATURE_TOP_GAP + $rows * static::SIGNATURE_HEIGHT + ($rows - 1) * self::SIGNATURE_ROW_GAP;
    }

    /**
     * The signature cards, two per row and kept together (a blank one to
     * sign by hand when there are no signers). On a page mostly filled by
     * the content they sit at its foot; on one the content barely uses (or
     * a new page, when there is no room left), right after the content,
     * unless the document keeps them at the foot (SIGNATURES_AT_FOOT).
     *
     * @param  list<Signatory>  $signatories
     * @param  string  $band  over the card of each signer who brings none of their own
     */
    protected function signatures(array $signatories, string $band = 'FIRMA'): void
    {
        $signatories = $signatories !== [] ? $signatories : [new Signatory('', '')];
        $rows = array_chunk($signatories, self::SIGNATURES_PER_ROW);
        $blockHeight = count($rows) * static::SIGNATURE_HEIGHT + (count($rows) - 1) * self::SIGNATURE_ROW_GAP;
        $bottom = $this->pageBottom();

        if ($this->GetY() + self::SIGNATURE_TOP_GAP + $blockHeight > $bottom) {
            $this->AddPage();
        }

        $usedHeight = $this->GetY() - self::CONTENT_TOP;
        $y = ! static::SIGNATURES_AT_FOOT && $usedHeight < ($bottom - self::CONTENT_TOP) / 2
            ? $this->GetY() + self::SIGNATURE_TOP_GAP
            : $bottom - $blockHeight;

        foreach ($rows as $row) {
            $rowWidth = count($row) * static::SIGNATURE_WIDTH + (count($row) - 1) * self::SIGNATURE_GAP;
            $x = self::MARGIN + ($this->contentWidth() - $rowWidth) / 2;

            foreach ($row as $signatory) {
                $this->signatureCard($signatory, $band, $x, $y);
                $x += static::SIGNATURE_WIDTH + self::SIGNATURE_GAP;
            }

            $y += static::SIGNATURE_HEIGHT + self::SIGNATURE_ROW_GAP;
        }

        $this->SetY($bottom);
    }

    /**
     * A bordered card: a pastel band, room to sign (holding the scanned
     * signature when there is one), the signature line and the signer's
     * name and position under it ("Nombre" and "Cargo"
     * placeholders when nobody is set up to sign).
     */
    private function signatureCard(Signatory $signatory, string $band, float $x, float $y): void
    {
        $width = static::SIGNATURE_WIDTH;
        $height = static::SIGNATURE_HEIGHT;
        $bandHeight = 5.0;

        $this->SetLineWidth(0.3);
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect($x, $y, $width, $bandHeight, 1.5, '1001', 'DF');
        $this->RoundedRect($x, $y, $width, $height, 1.5, '1111', 'D');

        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 7.5);
        $this->SetXY($x, $y);
        $this->Cell($width, $bandHeight, $signatory->band ?? $band, 0, 0, 'C', false, '', 0, false, 'T', 'M');

        $lineY = $y + $height - 10;
        if ($signatory->signatureImage !== null && is_file($signatory->signatureImage)) {
            $this->Image($signatory->signatureImage, $x + 15, $y + $bandHeight + 0.5, $width - 30, $lineY - $y - $bandHeight - 0.5, '', '', '', false, 300, '', false, false, 0, 'CB');
        }

        $this->SetDrawColor(...Palette::MUTED);
        $this->Line($x + 8, $lineY, $x + $width - 8, $lineY);

        $blank = $signatory->name === '' && $signatory->position === '';

        $this->SetTextColor(...($blank ? Palette::MUTED : Palette::TEXT));
        $this->SetFont('helvetica', 'B', 8);
        $this->SetXY($x + 2, $lineY + 1);
        $this->Cell($width - 4, 4.5, $blank ? 'Nombre' : mb_strtoupper($signatory->name), 0, 0, 'C', false, '', 1);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 7);
        $this->SetXY($x + 2, $lineY + 5);
        $this->Cell($width - 4, 4, $blank ? 'Cargo' : mb_strtoupper($signatory->position), 0, 0, 'C', false, '', 1);
    }

    /**
     * Starts a new page when less than $height is left on this one.
     */
    protected function keepSpace(float $height): void
    {
        if ($this->GetY() + $height > $this->pageBottom()) {
            $this->AddPage();
        }
    }

    /**
     * The height of a cell holding $lines lines at $fontSize points: TCPDF's
     * line height (the font size times the cell height ratio) plus the
     * vertical cell padding.
     */
    protected function linesHeight(int $lines, float $fontSize): float
    {
        $padding = $this->getCellPaddings();

        return $lines * ($fontSize / $this->getScaleFactor()) * $this->getCellHeightRatio() + $padding['T'] + $padding['B'] + 0.4;
    }

    protected function pageBottom(): float
    {
        return $this->getPageHeight() - $this->getBreakMargin();
    }

    protected function contentWidth(): float
    {
        return $this->getPageWidth() - 2 * self::MARGIN;
    }

    protected function money(float $value): string
    {
        return '$'.number_format($value, 2, '.', ',');
    }
}
