<?php

declare(strict_types=1);

namespace App\Accounting\RelativeVariations;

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
 * The Excel of the Variaciones relativas report, with what the screen
 * shows: the entity (with its logo), the fiscal year and the period on top,
 * then one row per account with both balances, the variation and the
 * percentage (blank when the previous balance is zero), the mayor accounts
 * in bold, the unchanged ones shaded, and the totals of the detail accounts
 * at the bottom. The legacy Excel computed the variation the other way
 * round (previous minus current, over the current balance).
 */
final readonly class RelativeVariationsSpreadsheet
{
    public const string FILE_NAME = 'variaciones relativas.xlsx';

    public const int HEADER_ROW = 7;

    private const string LAST_COLUMN = 'F';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Código', 14],
        'B' => ['Cuenta', 46],
        'C' => ['Saldo final vigencia anterior', 20],
        'D' => ['Saldo final vigencia actual', 20],
        'E' => ['Variación relativa', 20],
        'F' => ['Variación porcentual', 14],
    ];

    private const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    private const string PERCENT_FORMAT = '#,##0.00" %";[Red]-#,##0.00" %"';

    public function __construct(
        private Issuer $issuer,
        private RelativeVariationsCriteria $criteria,
        private RelativeVariationsResult $result,
        private string $generatedAt = '',
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Variaciones relativas')->setSubject('Contabilidad');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Variaciones relativas');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    public function subtitle(): string
    {
        return "Vigencia {$this->criteria->fiscalYear} frente a ".($this->criteria->fiscalYear - 1)
            .'   ·   Periodo '.$this->criteria->period->name
            ." ({$this->criteria->dateFrom()} a {$this->criteria->dateTo()})";
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['VARIACIONES RELATIVAS', 12, true, Palette::PRIMARY],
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
        $sheet->getRowDimension($header)->setRowHeight(30);
    }

    /**
     * @return int the last row written (the header row when there are none)
     */
    private function body(Worksheet $sheet): int
    {
        $last = self::LAST_COLUMN;
        $row = self::HEADER_ROW;
        foreach ($this->result->lines as $line) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", $line->account, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $line->name, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", round($line->previousBalance, 2), DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("D{$row}", round($line->currentBalance, 2), DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("E{$row}", round($line->relativeVariation, 2), DataType::TYPE_NUMERIC);
            if ($line->percentVariation !== null) {
                $sheet->setCellValueExplicit("F{$row}", round($line->percentVariation, 2), DataType::TYPE_NUMERIC);
            }

            if ($line->isUnchanged()) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
            }
            if (! $line->isDetail) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("C{$first}:E{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            $sheet->getStyle("F{$first}:F{$row}")->getNumberFormat()->setFormatCode(self::PERCENT_FORMAT);
            $sheet->getStyle("B{$first}:B{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * The totals of the detail accounts, as the screen shows them.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $row = $lastRow + 1;
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'TOTALES');
        $sheet->setCellValueExplicit("C{$row}", round($this->result->previousTotal, 2), DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit("D{$row}", round($this->result->currentTotal, 2), DataType::TYPE_NUMERIC);
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("C{$row}:D{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);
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
        $page->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $page->setPaperSize(PageSetup::PAPERSIZE_LETTER);
        $page->setFitToWidth(1);
        $page->setFitToHeight(0);
        $page->setRowsToRepeatAtTopByStartAndEnd($header, $header);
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
