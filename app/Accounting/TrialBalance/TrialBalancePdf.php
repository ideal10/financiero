<?php

declare(strict_types=1);

namespace App\Accounting\TrialBalance;

use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\TitleCase;
use TCPDF;

/**
 * Lays out the trial balance on a portrait Letter page, in the interface
 * palette: a header with the entity and the period, the account range and
 * cost center as summary boxes, the accounts table (its header repeats on
 * every page) with the totals kept with the last row, and a footer with the
 * entity's contact details and who printed the report.
 *
 *     $pdf = new TrialBalancePdf($issuer, $report, Branding::logoPath(), 'jdoe', '10.0.0.1', '04/12/2026 14:30');
 *     $pdf->render()->Output('balance_de_prueba.pdf', 'I');
 */
final class TrialBalancePdf extends TCPDF
{
    private const float MARGIN = 10.0;

    private const float CONTENT_TOP = 42.0;

    private const float LINE_HEIGHT = 3.4;

    private const float HEADER_HEIGHT = 10.0;

    private const float TOTALS_HEIGHT = 7.0;

    private const float CODE_WIDTH = 24.0;

    private const float AMOUNT_WIDTH = 30.0;

    private const float PANEL_WIDTH = 54.0;

    public function __construct(
        private readonly Issuer $issuer,
        private readonly TrialBalanceReport $report,
        private readonly ?string $logoPath = null,
        private readonly string $printedBy = '',
        private readonly string $ipAddress = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct('P', 'mm', 'LETTER', true, 'UTF-8', false);

        $this->SetCreator('IDEAL.10');
        $this->SetAuthor($issuer->name);
        $this->SetTitle('Balance de prueba');
        $this->SetSubject('Balance de prueba');
        $this->SetMargins(self::MARGIN, self::CONTENT_TOP, self::MARGIN);
        $this->SetFooterMargin(16);
        $this->SetAutoPageBreak(true, 21);
        $this->setCellPaddings(1.5, 0.8, 1.5, 0.8);
        $this->SetLineWidth(0.2);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summary();
        $this->accountsTable();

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

        $panelX = self::MARGIN + $width - 2 - self::PANEL_WIDTH;
        $titleWidth = $panelX - 2 - 44;

        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 12);
        $this->SetXY(44, 12.5);
        $this->Cell($titleWidth, 7, mb_strtoupper($this->issuer->name), 0, 0, 'C', false, '', 1);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 9);
        $this->SetXY(44, 19.5);
        $this->Cell($titleWidth, 5, 'NIT: '.$this->issuer->taxId, 0, 0, 'C');

        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 11);
        $this->SetXY(44, 27);
        $this->Cell($titleWidth, 7, 'BALANCE DE PRUEBA', 0, 0, 'C');

        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->RoundedRect($panelX, 12, self::PANEL_WIDTH, 23, 1.5, '1111', 'F');

        $rows = [
            'Desde' => $this->report->dateFrom,
            'Hasta' => $this->report->dateTo,
            'Impreso' => $this->printedAt,
        ];
        $y = 13.5;
        foreach ($rows as $label => $value) {
            $this->SetXY($panelX + 2, $y);
            $this->SetTextColor(...Palette::HEADER_TEXT);
            $this->SetFont('helvetica', 'B', 7.5);
            $this->Cell(16, 6.5, mb_strtoupper($label), 0, 0, 'L');
            $this->SetTextColor(...Palette::TEXT);
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell(self::PANEL_WIDTH - 20, 6.5, $value, 0, 0, 'R', false, '', 1);
            $y += 6.7;
        }
    }

    /**
     * The entity's contact details over a row with who printed the report
     * and from where, the software vendor and the page number.
     */
    public function Footer(): void
    {
        $width = $this->contentWidth();
        $y = $this->getPageHeight() - 16;

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->Line(self::MARGIN, $y, self::MARGIN + $width, $y);

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 6.5);
        $this->SetXY(self::MARGIN, $y + 1.5);
        $this->Cell($width, 4, implode('   ·   ', $this->issuer->contactLines()), 0, 0, 'C', false, '', 1);

        $printedBy = array_filter([
            $this->printedBy !== '' ? 'Impreso por: '.$this->printedBy : '',
            $this->ipAddress !== '' ? 'IP: '.$this->ipAddress : '',
        ]);
        $third = $width / 3;

        $this->SetFont('helvetica', '', 7);
        $this->SetXY(self::MARGIN, $y + 6);
        $this->Cell($third, 5, implode('   ·   ', $printedBy), 0, 0, 'L', false, '', 1);

        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 7);
        $this->Cell($third, 5, 'IDEAL.10 S.A.S', 0, 0, 'C');

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', '', 7);
        $this->Cell($third, 5, $this->getAliasRightShift().'Página '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, 0, 'R');
    }

    /**
     * The account range and the cost center, as two labelled boxes.
     */
    private function summary(): void
    {
        $gap = 2.0;
        $boxWidth = ($this->contentWidth() - $gap) / 2;
        $height = 13.0;
        $top = $this->GetY();

        $costCenter = $this->report->costCenter !== '' ? $this->report->costCenter : 'Todos';
        $this->summaryBox(self::MARGIN, $top, $boxWidth, $height, 'Cuentas', $this->report->accountRange());
        $this->summaryBox(self::MARGIN + $boxWidth + $gap, $top, $boxWidth, $height, 'Centro de costo', $costCenter);

        $this->SetXY(self::MARGIN, $top + $height + 5);
    }

    private function summaryBox(float $x, float $y, float $width, float $height, string $label, string $value): void
    {
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetLineWidth(0.3);
        $this->RoundedRect($x, $y, $width, $height, 1.5, '1111', 'D');

        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', 'B', 6.5);
        $this->SetXY($x + 1, $y + 1.5);
        $this->Cell($width - 2, 4, mb_strtoupper($label), 0, 0, 'L');

        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 10);
        $this->SetXY($x + 1, $y + 6);
        $this->Cell($width - 2, 5.5, $value, 0, 0, 'L', false, '', 1);
    }

    private function accountsTable(): void
    {
        $this->tableHeader();

        $lastIndex = count($this->report->lines) - 1;
        foreach ($this->report->lines as $index => $line) {
            $this->tableRow($line, $index % 2 === 1, $index === $lastIndex ? self::TOTALS_HEIGHT : 0.0);
        }

        if ($this->GetY() + self::TOTALS_HEIGHT > $this->getPageHeight() - $this->getBreakMargin()) {
            $this->AddPage();
        }

        $totals = [
            $this->report->totalOpeningBalance,
            $this->report->totalDebits,
            $this->report->totalCredits,
            $this->report->totalClosingBalance,
        ];

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8);
        $this->Cell(self::CODE_WIDTH + $this->nameWidth(), self::TOTALS_HEIGHT, 'TOTALES', 1, 0, 'R', true);
        foreach ($totals as $position => $total) {
            $this->Cell(self::AMOUNT_WIDTH, self::TOTALS_HEIGHT, $this->amount($total), 1, $position === 3 ? 1 : 0, 'R', true, '', 1);
        }
    }

    /**
     * Two header rows: the debits and credits are grouped under "Movimiento".
     */
    private function tableHeader(): void
    {
        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 7.5);

        $x = self::MARGIN;
        $y = $this->GetY();
        $half = self::HEADER_HEIGHT / 2;
        $headerCell = function (float $x, float $y, float $width, float $height, string $label): void {
            $this->MultiCell($width, $height, $label, 1, 'C', true, 0, $x, $y, true, 0, false, true, $height, 'M');
        };

        $headerCell($x, $y, self::CODE_WIDTH, self::HEADER_HEIGHT, 'Código');
        $x += self::CODE_WIDTH;
        $headerCell($x, $y, $this->nameWidth(), self::HEADER_HEIGHT, 'Nombre de la cuenta');
        $x += $this->nameWidth();
        $headerCell($x, $y, self::AMOUNT_WIDTH, self::HEADER_HEIGHT, 'Saldo anterior');
        $x += self::AMOUNT_WIDTH;
        $headerCell($x, $y, 2 * self::AMOUNT_WIDTH, $half, 'Movimiento');
        $headerCell($x, $y + $half, self::AMOUNT_WIDTH, $half, 'Débitos');
        $headerCell($x + self::AMOUNT_WIDTH, $y + $half, self::AMOUNT_WIDTH, $half, 'Créditos');
        $x += 2 * self::AMOUNT_WIDTH;
        $headerCell($x, $y, self::AMOUNT_WIDTH, self::HEADER_HEIGHT, 'Saldo final');

        $this->SetXY(self::MARGIN, $y + self::HEADER_HEIGHT);
    }

    /**
     * @param  float  $keepWith  height that must fit after the row on the
     *                           same page (the totals after the last row)
     */
    private function tableRow(TrialBalanceLine $line, bool $striped, float $keepWith): void
    {
        $cells = [
            [$line->accountCode, self::CODE_WIDTH, 'L'],
            [TitleCase::convert($line->accountName), $this->nameWidth(), 'L'],
            [$this->amount($line->openingBalance), self::AMOUNT_WIDTH, 'R'],
            [$this->amount($line->debits), self::AMOUNT_WIDTH, 'R'],
            [$this->amount($line->credits), self::AMOUNT_WIDTH, 'R'],
            [$this->amount($line->closingBalance), self::AMOUNT_WIDTH, 'R'],
        ];

        $this->SetFont('helvetica', '', 7.5);
        $lines = 1;
        foreach ($cells as [$text, $width]) {
            $lines = max($lines, $this->getNumLines($text, $width));
        }
        $height = max(6.0, $lines * self::LINE_HEIGHT + 1.6);

        if ($this->GetY() + $height + $keepWith > $this->getPageHeight() - $this->getBreakMargin()) {
            $this->AddPage();
            $this->tableHeader();
            $this->SetFont('helvetica', '', 7.5);
        }

        $this->SetDrawColor(...Palette::BORDER);
        $this->SetFillColor(...($striped ? Palette::STRIPE : Palette::WHITE));
        $this->SetTextColor(...Palette::TEXT);

        foreach ($cells as [$text, $width, $align]) {
            $this->MultiCell($width, $height, $text, 1, $align, true, 0, null, null, true, 0, false, true, $height, 'M');
        }
        $this->Ln();
    }

    /**
     * Formatted as the balance screens show it: 1.234.567,89.
     */
    private function amount(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function nameWidth(): float
    {
        return $this->contentWidth() - self::CODE_WIDTH - 4 * self::AMOUNT_WIDTH;
    }

    private function contentWidth(): float
    {
        return $this->getPageWidth() - 2 * self::MARGIN;
    }
}
