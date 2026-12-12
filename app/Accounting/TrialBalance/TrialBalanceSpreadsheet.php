<?php

declare(strict_types=1);

namespace App\Accounting\TrialBalance;

use App\Pdf\Issuer;
use App\Pdf\Palette;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel of the trial balance, in the interface palette: the entity (with
 * its logo), the title, the period, the account range and the cost center on
 * top, then one striped row per account with the codes and the amounts as
 * numbers (the codes as plain numbers, so a lookup against another sheet
 * matches them), the accounts shorter than 9 digits (the mayor ones) in bold
 * as the legacy Excel had them, and the report's totals at the bottom.
 * The header row is frozen and filterable, and the sheet prints portrait,
 * one page wide.
 *
 *     $spreadsheet = (new TrialBalanceSpreadsheet($issuer, $report, '11/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class TrialBalanceSpreadsheet
{
    public const string FILE_NAME = 'balance de prueba.xlsx';

    public const int HEADER_ROW = 7;

    private const string LAST_COLUMN = 'F';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Cuenta', 16],
        'B' => ['Nombre cuenta', 48],
        'C' => ['Saldo inicial', 19],
        'D' => ['Débitos', 19],
        'E' => ['Créditos', 19],
        'F' => ['Saldo final', 19],
    ];

    private const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    /** Accounts shorter than this show in bold. */
    private const int DETAIL_DIGITS = 9;

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private TrialBalanceReport $report,
        private string $generatedAt = '',
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle('Balance de prueba')
            ->setSubject('Contabilidad')
            ->setCategory('Balance de prueba');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Balance de prueba');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    /**
     * The period, the account range and the cost center of the report.
     */
    public function subtitle(): string
    {
        $parts = [];
        if ($this->report->dateFrom !== '' || $this->report->dateTo !== '') {
            $parts[] = "Del {$this->report->dateFrom} al {$this->report->dateTo}";
        }
        $parts[] = 'Cuentas: '.$this->report->accountRange();
        $parts[] = 'Centro de costo: '.($this->report->costCenter !== '' ? $this->report->costCenter : 'Todos');

        return implode('   ·   ', $parts);
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['BALANCE DE PRUEBA', 12, true, Palette::PRIMARY],
            4 => [$this->subtitle(), 9, false, Palette::MUTED],
            5 => [$this->generatedAt !== '' ? 'Generado el '.$this->generatedAt : '', 9, false, Palette::MUTED],
        ];
        foreach ($lines as $row => [$text, $size, $bold, $color]) {
            $sheet->mergeCells("B{$row}:{$last}{$row}");
            $sheet->setCellValueExplicit("B{$row}", $text, DataType::TYPE_STRING);
            $sheet->getStyle("B{$row}")->getFont()->setSize($size)->setBold($bold)->getColor()->setRGB(self::hex($color));
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight($row === 1 ? 22 : 16);
        }
        $sheet->getStyle('B4:B5')->getFont()->setItalic(true);
        $sheet->getStyle("A5:{$last}5")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));

        if ($this->logoPath !== '' && is_file($this->logoPath)) {
            $logo = new Drawing();
            $logo->setName('Logo');
            $logo->setPath($this->logoPath);
            $logo->setHeight(72);
            $logo->setCoordinates('A1');
            $logo->setOffsetX(6);
            $logo->setOffsetY(4);
            $logo->setWorksheet($sheet);
        }

        $header = self::HEADER_ROW;
        foreach (self::COLUMNS as $column => [$title]) {
            $sheet->setCellValue("{$column}{$header}", $title);
        }
        $style = $sheet->getStyle("A{$header}:{$last}{$header}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $style->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $sheet->getRowDimension($header)->setRowHeight(22);
    }

    /**
     * @return int the last row written (the header row when there are none)
     */
    private function body(Worksheet $sheet): int
    {
        $last = self::LAST_COLUMN;
        $row = self::HEADER_ROW;
        foreach ($this->report->lines as $index => $line) {
            $row++;
            $isNumericCode = ctype_digit($line->accountCode) && strlen($line->accountCode) <= 15;
            $sheet->setCellValueExplicit("A{$row}", $isNumericCode ? (float) $line->accountCode : $line->accountCode, $isNumericCode ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $line->accountName, DataType::TYPE_STRING);
            foreach (['C' => $line->openingBalance, 'D' => $line->debits, 'E' => $line->credits, 'F' => $line->closingBalance] as $column => $amount) {
                $sheet->setCellValueExplicit("{$column}{$row}", round($amount, 2), DataType::TYPE_NUMERIC);
            }

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
            if (strlen($line->accountCode) < self::DETAIL_DIGITS) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("C{$first}:F{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            $sheet->getStyle("A{$first}:A{$row}")->getNumberFormat()->setFormatCode('0');
            $sheet->getStyle("A{$first}:A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B{$first}:B{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * The report's totals under the rows. Values, not sums of the column:
     * the rows nest the mayor accounts over their auxiliary ones.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $row = $lastRow + 1;

        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'TOTALES');
        $totals = [
            'C' => $this->report->totalOpeningBalance,
            'D' => $this->report->totalDebits,
            'E' => $this->report->totalCredits,
            'F' => $this->report->totalClosingBalance,
        ];
        foreach ($totals as $column => $amount) {
            $sheet->setCellValueExplicit("{$column}{$row}", round($amount, 2), DataType::TYPE_NUMERIC);
        }
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("C{$row}:F{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $count = count($this->report->lines);
        $row++;
        $sheet->mergeCells("A{$row}:{$last}{$row}");
        $sheet->setCellValue("A{$row}", $count === 1 ? '1 cuenta' : "{$count} cuentas");
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::hex(Palette::MUTED));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
    }

    private function layout(Worksheet $sheet, int $lastRow): void
    {
        $header = self::HEADER_ROW;
        foreach (self::COLUMNS as $column => [, $width]) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('C'.($header + 1));
        if ($lastRow > $header) {
            $sheet->setAutoFilter("A{$header}:".self::LAST_COLUMN.$lastRow);
        }
        $sheet->setSelectedCell('A'.($header + 1));

        $page = $sheet->getPageSetup();
        $page->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $page->setPaperSize(PageSetup::PAPERSIZE_LETTER);
        $page->setFitToWidth(1);
        $page->setFitToHeight(0);
        $page->setRowsToRepeatAtTopByStartAndEnd($header, $header);
        $page->setHorizontalCentered(true);
        $sheet->getPageMargins()->setTop(0.5)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        $sheet->getHeaderFooter()->setOddFooter('&L&8'.str_replace('&', '&&', $this->issuer->name).'&R&8Página &P de &N');
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
