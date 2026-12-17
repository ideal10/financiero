<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Traslados;

use App\Pdf\Signatory;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use TCPDF;

/**
 * Lays out the budget transfer certificate on a landscape Letter page, in the
 * interface palette: a header with the entity and the certificate data, the
 * act summary, the lines table (its header repeats on every page), the totals,
 * the amount in words and the signatures.
 *
 *     $pdf = new TransferCertificatePdf($issuer, $certificate, Branding::logoPath());
 *     $pdf->render()->Output('traslado.pdf', 'I');
 */
final class TransferCertificatePdf extends TCPDF
{
    private const float MARGIN = 10.0;

    private const float CONTENT_TOP = 42.0;

    private const float LINE_HEIGHT = 3.4;

    private const float TOTALS_HEIGHT = 7.0;

    private const float SIGNATURE_WIDTH = 75.0;

    private const float SIGNATURE_GAP = 15.0;

    private const int SIGNATURES_PER_ROW = 3;

    /** @var list<array{label: string, width: float, align: string}> */
    private const array COLUMNS = [
        ['label' => 'Tipo de gasto', 'width' => 22.0, 'align' => 'L'],
        ['label' => 'Sección presupuestal', 'width' => 28.0, 'align' => 'L'],
        ['label' => 'Medio pago', 'width' => 12.0, 'align' => 'C'],
        ['label' => 'Vigencia del gasto', 'width' => 18.0, 'align' => 'L'],
        ['label' => 'Proyecto', 'width' => 40.0, 'align' => 'L'],
        ['label' => 'Programático', 'width' => 32.0, 'align' => 'L'],
        ['label' => 'Cuenta', 'width' => 35.0, 'align' => 'L'],
        ['label' => 'Fuente', 'width' => 24.4, 'align' => 'L'],
        ['label' => 'Crédito', 'width' => 24.0, 'align' => 'R'],
        ['label' => 'Contracrédito', 'width' => 24.0, 'align' => 'R'],
    ];

    public function __construct(
        private readonly Issuer $issuer,
        private readonly TransferCertificate $certificate,
        private readonly ?string $logoPath = null,
        private readonly string $decimalSeparator = '.',
        private readonly string $thousandsSeparator = ',',
    ) {
        parent::__construct('L', 'mm', 'LETTER', true, 'UTF-8', false);

        $title = 'Certificado de traslado presupuestal '.$certificate->number;
        $this->SetCreator('IDEAL.10');
        $this->SetAuthor($issuer->name);
        $this->SetTitle($title);
        $this->SetSubject($title);
        $this->SetMargins(self::MARGIN, self::CONTENT_TOP, self::MARGIN);
        $this->SetFooterMargin(14);
        $this->SetAutoPageBreak(true, 20);
        $this->setCellPaddings(1.5, 0.8, 1.5, 0.8);
        $this->SetLineWidth(0.2);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summary();
        $this->linesTable();
        $this->amountInWords();
        $this->signatures();

        return $this;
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

        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 13);
        $this->SetXY(44, 12.5);
        $this->Cell(158, 7, mb_strtoupper($this->issuer->name), 0, 0, 'C', false, '', 1);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 9);
        $this->SetXY(44, 19.5);
        $this->Cell(158, 5, 'NIT: '.$this->issuer->taxId, 0, 0, 'C');

        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 11);
        $this->SetXY(44, 27);
        $this->Cell(158, 7, 'CERTIFICADO DE TRASLADO PRESUPUESTAL', 0, 0, 'C');

        $panelX = 206.0;
        $panelWidth = self::MARGIN + $width - 2 - $panelX;
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect($panelX, 12, $panelWidth, 23, 1.5, '1111', 'F');

        $rows = [
            'No.' => $this->certificate->number,
            'Fecha' => $this->certificate->date,
            'Vigencia' => $this->certificate->fiscalYear,
        ];
        $y = 13.5;
        foreach ($rows as $label => $value) {
            $this->SetXY($panelX + 2, $y);
            $this->SetTextColor(...Palette::HEADER_TEXT);
            $this->SetFont('helvetica', 'B', 7.5);
            $this->Cell(20, 6.5, mb_strtoupper($label), 0, 0, 'L');
            $this->SetTextColor(...Palette::TEXT);
            $this->SetFont('helvetica', 'B', 9.5);
            $this->Cell($panelWidth - 24, 6.5, $value, 0, 0, 'R');
            $y += 6.7;
        }
    }

    public function Footer(): void
    {
        $width = $this->contentWidth();
        $y = $this->getPageHeight() - 14;

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->Line(self::MARGIN, $y, self::MARGIN + $width, $y);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 7);
        $this->SetXY(self::MARGIN, $y + 1.5);
        $this->Cell($width - 30, 5, implode('   ·   ', $this->issuer->contactLines()), 0, 0, 'L', false, '', 1);
        $this->Cell(30, 5, 'Página '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, 0, 'R');
    }

    /**
     * The act, its status and the transferred amount, as three labelled boxes.
     */
    private function summary(): void
    {
        $gap = 2.0;
        $statusWidth = 37.0;
        $amountWidth = 50.0;
        $actWidth = $this->contentWidth() - $statusWidth - $amountWidth - 2 * $gap;

        $this->SetFont('helvetica', '', 8.5);
        $actLines = max(1, $this->getNumLines($this->certificate->administrativeAct, $actWidth - 2));
        $height = max(15.0, 8.5 + $actLines * 3.8);
        $top = $this->GetY();

        $x = self::MARGIN;
        $this->summaryBox($x, $top, $actWidth, $height, 'Acto administrativo', $this->certificate->administrativeAct, 'L', false);
        $x += $actWidth + $gap;
        $this->summaryBox($x, $top, $statusWidth, $height, 'Estado', $this->certificate->status, 'C', true);
        $x += $statusWidth + $gap;
        $this->summaryBox($x, $top, $amountWidth, $height, 'Valor del traslado', $this->money($this->certificate->transferAmount()), 'R', true);

        $this->SetXY(self::MARGIN, $top + $height + 5);
    }

    private function summaryBox(float $x, float $y, float $width, float $height, string $label, string $value, string $align, bool $emphasis): void
    {
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->RoundedRect($x, $y, $width, $height, 1.5, '1111', 'D');

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', 'B', 6.5);
        $this->SetXY($x + 1, $y + 1.5);
        $this->Cell($width - 2, 4, mb_strtoupper($label), 0, 0, $align);

        $this->SetTextColor(...($emphasis ? Palette::HEADER_TEXT : Palette::TEXT));
        $this->SetFont('helvetica', $emphasis ? 'B' : '', $emphasis ? 11 : 8.5);
        $this->SetXY($x + 1, $y + 6);
        $this->MultiCell($width - 2, $height - 7.5, $value, 0, $align, false, 1, null, null, true, 0, false, true, $height - 7.5, $emphasis ? 'M' : 'T');
    }

    private function linesTable(): void
    {
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 9);
        $this->Cell(0, 6, 'Cuentas CCPET y clasificadores complementarios', 0, 1, 'L');
        $this->Ln(1);
        $this->tableHeader();

        $lastIndex = count($this->certificate->lines) - 1;
        foreach ($this->certificate->lines as $index => $line) {
            $cells = [
                $line->expenseType,
                $line->budgetSection,
                $line->paymentMethod,
                $line->expenseValidity,
                $line->project,
                $line->programmatic,
                $line->account,
                $line->fundingSource,
                $line->credit > 0 ? $this->money($line->credit) : '',
                $line->counterCredit > 0 ? $this->money($line->counterCredit) : '',
            ];
            $this->tableRow($cells, $index % 2 === 1, $index === $lastIndex ? self::TOTALS_HEIGHT : 0.0);
        }

        $labelWidth = array_sum(array_column(array_slice(self::COLUMNS, 0, -2), 'width'));
        $moneyWidth = self::COLUMNS[8]['width'];
        if ($this->GetY() + self::TOTALS_HEIGHT > $this->getPageHeight() - $this->getBreakMargin()) {
            $this->AddPage();
        }
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8);
        $this->Cell($labelWidth, self::TOTALS_HEIGHT, 'TOTALES', 1, 0, 'R', true);
        $this->Cell($moneyWidth, self::TOTALS_HEIGHT, $this->money($this->certificate->totalCredit()), 1, 0, 'R', true);
        $this->Cell($moneyWidth, self::TOTALS_HEIGHT, $this->money($this->certificate->totalCounterCredit()), 1, 1, 'R', true);
        $this->Ln(5);
    }

    private function tableHeader(): void
    {
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 7);

        foreach (self::COLUMNS as $column) {
            $this->MultiCell($column['width'], 8, $column['label'], 1, 'C', true, 0, null, null, true, 0, false, true, 8, 'M');
        }
        $this->Ln();
    }

    /**
     * @param  list<string>  $cells  one per column
     * @param  float  $keepWith  height that must fit after the row on the
     *                           same page (the totals after the last row)
     */
    private function tableRow(array $cells, bool $striped, float $keepWith): void
    {
        $this->SetFont('helvetica', '', 7);

        $lines = 1;
        foreach (self::COLUMNS as $position => $column) {
            $lines = max($lines, $this->getNumLines($cells[$position], $column['width']));
        }
        $height = max(7.0, $lines * self::LINE_HEIGHT + 1.6);

        if ($this->GetY() + $height + $keepWith > $this->getPageHeight() - $this->getBreakMargin()) {
            $this->AddPage();
            $this->tableHeader();
            $this->SetFont('helvetica', '', 7);
        }

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...($striped ? Palette::STRIPE : Palette::WHITE));
        $this->SetTextColor(...Palette::TEXT);

        foreach (self::COLUMNS as $position => $column) {
            $this->MultiCell($column['width'], $height, $cells[$position], 1, $column['align'], true, 0, null, null, true, 0, false, true, $height, 'M');
        }
        $this->Ln();
    }

    private function amountInWords(): void
    {
        $words = trim($this->certificate->amountInWords);
        if ($words === '') {
            return;
        }

        $text = mb_strtoupper($words).' M/CTE';
        $width = $this->contentWidth();
        $this->SetFont('helvetica', 'B', 8.5);
        $height = max(1, $this->getNumLines($text, $width - 4)) * 4 + 7;

        if ($this->GetY() + $height > $this->getPageHeight() - $this->getBreakMargin()) {
            $this->AddPage();
        }

        $top = $this->GetY();
        $this->SetFillColor(...Palette::STRIPE);
        $this->SetDrawColor(...Palette::BORDER);
        $this->RoundedRect(self::MARGIN, $top, $width, $height, 1.5, '1111', 'DF');

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', 'B', 6.5);
        $this->SetXY(self::MARGIN + 1, $top + 1.5);
        $this->Cell($width - 2, 4, 'SON', 0, 1, 'L');

        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetX(self::MARGIN + 1);
        $this->MultiCell($width - 2, 4, $text, 0, 'L');

        $this->SetY($top + $height);
    }

    private function signatures(): void
    {
        $rows = array_chunk($this->certificate->signatories, self::SIGNATURES_PER_ROW);

        foreach ($rows as $row) {
            if ($this->GetY() + 32 > $this->getPageHeight() - $this->getBreakMargin()) {
                $this->AddPage();
            }

            $lineY = $this->GetY() + 22;
            $rowWidth = count($row) * self::SIGNATURE_WIDTH + (count($row) - 1) * self::SIGNATURE_GAP;
            $x = self::MARGIN + ($this->contentWidth() - $rowWidth) / 2;

            foreach ($row as $signatory) {
                $this->signature($signatory, $x, $lineY);
                $x += self::SIGNATURE_WIDTH + self::SIGNATURE_GAP;
            }

            $this->SetY($lineY + 10);
        }
    }

    private function signature(Signatory $signatory, float $x, float $lineY): void
    {
        $this->SetDrawColor(...Palette::MUTED);
        $this->SetLineWidth(0.3);
        $this->Line($x, $lineY, $x + self::SIGNATURE_WIDTH, $lineY);

        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 8);
        $this->SetXY($x, $lineY + 0.8);
        $this->Cell(self::SIGNATURE_WIDTH, 4, mb_strtoupper($signatory->name), 0, 0, 'C', false, '', 1);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 7);
        $this->SetXY($x, $lineY + 4.8);
        $this->Cell(self::SIGNATURE_WIDTH, 4, mb_strtoupper($signatory->position), 0, 0, 'C', false, '', 1);
    }

    private function money(float $value): string
    {
        return '$ '.number_format($value, 2, $this->decimalSeparator, $this->thousandsSeparator);
    }

    private function contentWidth(): float
    {
        return $this->getPageWidth() - 2 * self::MARGIN;
    }
}
