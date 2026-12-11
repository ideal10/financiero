<?php

declare(strict_types=1);

namespace App\Accounting\BankReconciliation;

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
 * The Excel of the Informe Conciliación screen, in the interface palette: the
 * entity (with its logo), the title and the period on top, then one striped,
 * numbered row per account the screen shows, with its amounts as numbers and
 * its status in the screen's badge colours (a difference in red), and the
 * totals and the count per status at the bottom. The header row is frozen and
 * filterable, and the sheet prints landscape, one page wide.
 *
 *     $spreadsheet = (new BankReconciliationSpreadsheet($issuer, $lines, '2026-10-01', '2026-10-31', '11/12/2026 10:30'))->build();
 */
final readonly class BankReconciliationSpreadsheet
{
    public const string FILE_NAME = 'conciliacion bancaria.xlsx';

    public const int HEADER_ROW = 6;

    private const string LAST_COLUMN = 'H';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['N°', 6],
        'B' => ['Cuenta contable', 16],
        'C' => ['Banco', 40],
        'D' => ['Saldo extracto', 18],
        'E' => ['Saldo extracto calc', 18],
        'F' => ['Diferencia', 16],
        'G' => ['Saldo libros', 18],
        'H' => ['Estado', 14],
    ];

    private const string AMOUNT_FORMAT = '"$"#,##0.00;[Red]-"$"#,##0.00';

    private const string DIFFERENCE_TEXT = 'B91C1C';

    /** Status => [text, fill], as the screen's badges. */
    private const array STATUS_COLOURS = [
        'reconciled' => ['006045', 'D0FAE5'],
        'in_progress' => ['92400E', 'FEF3C7'],
        'not_reconciled' => ['B91C1C', 'FEE2E2'],
    ];

    /**
     * @param  list<BankReconciliationLine>  $lines  the rows on the screen
     * @param  string  $dateFrom  the period's first day (Y-m-d), as the filters hold it; empty to leave the period out
     * @param  string  $dateTo  the period's last day (Y-m-d)
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private array $lines,
        private string $dateFrom,
        private string $dateTo,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle('Informe conciliación bancaria')
            ->setSubject('Contabilidad')
            ->setCategory('Conciliación');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Conciliación');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    /**
     * The period of the filters and when the file was made.
     */
    public function subtitle(): string
    {
        $generated = 'Generado el '.$this->generatedAt;
        if ($this->dateFrom === '' && $this->dateTo === '') {
            return $generated;
        }

        return 'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo).'   ·   '.$generated;
    }

    /**
     * How many accounts there are of each status, those with any: "2
     * Conciliado · 1 En Proceso".
     */
    public function statusSummary(): string
    {
        $parts = [];
        foreach (BankReconciliationStatus::cases() as $status) {
            $count = count(array_filter($this->lines, fn (BankReconciliationLine $line): bool => $line->status === $status));
            if ($count > 0) {
                $parts[] = "{$count} {$status->label()}";
            }
        }

        return implode('   ·   ', $parts);
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['INFORME CONCILIACIÓN BANCARIA', 12, true, Palette::PRIMARY],
            4 => [$this->subtitle(), 9, false, Palette::MUTED],
        ];
        foreach ($lines as $row => [$text, $size, $bold, $color]) {
            $sheet->mergeCells("B{$row}:{$last}{$row}");
            $sheet->setCellValueExplicit("B{$row}", $text, DataType::TYPE_STRING);
            $sheet->getStyle("B{$row}")->getFont()->setSize($size)->setBold($bold)->getColor()->setRGB(self::hex($color));
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight($row === 1 ? 22 : 17);
        }
        $sheet->getStyle('B4')->getFont()->setItalic(true);
        $sheet->getStyle("A4:{$last}4")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));

        if ($this->logoPath !== '' && is_file($this->logoPath)) {
            $logo = new Drawing();
            $logo->setName('Logo');
            $logo->setPath($this->logoPath);
            $logo->setHeight(64);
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
        foreach ($this->lines as $index => $line) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", $index + 1, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$row}", $line->account, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $line->bankName, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", round($line->statementBalance, 2), DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("E{$row}", round($line->calculatedBalance, 2), DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("F{$row}", round($line->difference, 2), DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("G{$row}", round($line->bookBalance, 2), DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("H{$row}", $line->status->label(), DataType::TYPE_STRING);

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
            if ($line->difference != 0.0) {
                $sheet->getStyle("F{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::DIFFERENCE_TEXT);
            }
            [$text, $fill] = self::STATUS_COLOURS[$line->status->value];
            $status = $sheet->getStyle("H{$row}");
            $status->getFont()->setBold(true)->getColor()->setRGB($text);
            $status->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fill);
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("D{$first}:G{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            foreach (['A', 'B', 'H'] as $column) {
                $sheet->getStyle("{$column}{$first}:{$column}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->getStyle("C{$first}:C{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * The sums of every account and how many there are of each status, under
     * the rows. Formulas, so they follow the rows if the user edits them.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $first = self::HEADER_ROW + 1;
        $row = $lastRow + 1;
        $count = count($this->lines);

        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS");
        foreach (['D', 'E', 'F', 'G'] as $column) {
            $formula = $lastRow < $first ? '=0' : "=SUM({$column}{$first}:{$column}{$lastRow})";
            $sheet->setCellValueExplicit("{$column}{$row}", $formula, DataType::TYPE_FORMULA);
        }
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("D{$row}:G{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $summary = $this->statusSummary();
        if ($summary !== '') {
            $row++;
            $sheet->mergeCells("A{$row}:{$last}{$row}");
            $sheet->setCellValue("A{$row}", $summary);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::hex(Palette::MUTED));
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        }
    }

    private function layout(Worksheet $sheet, int $lastRow): void
    {
        $header = self::HEADER_ROW;
        foreach (self::COLUMNS as $column => [, $width]) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A'.($header + 1));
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
        $page->setHorizontalCentered(true);
        $sheet->getPageMargins()->setTop(0.5)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        $sheet->getHeaderFooter()->setOddFooter('&L&8'.str_replace('&', '&&', $this->issuer->name).'&R&8Página &P de &N');
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
