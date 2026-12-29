<?php

declare(strict_types=1);

namespace App\Spreadsheet;

use App\Pdf\Issuer;
use App\Pdf\Palette;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel of a report or search listing, in the interface palette, as the
 * redesigned screens export it: the entity (with its logo), the title and
 * the filters on top; the column headings on the pastel fill, frozen and
 * filterable; one striped row per record, with group bands, subtotals,
 * bold (Mayor) and muted (annulled) rows where the listing has them; and the totals row and
 * notes at the bottom. The sheet prints landscape, one page wide, with the
 * headings repeated on every page.
 *
 * Every cell is written with its type: TEXT keeps codes and document
 * numbers as text (no lost leading zeros), NUMBER writes whole numbers as
 * numbers, AMOUNT and PERCENT as numbers with their format, DATE as an Excel
 * date (from Y-m-d or d/m/Y; anything else stays text).
 *
 *     $columns = [
 *         ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
 *         ['title' => 'Comprobante', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
 *         ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
 *     ];
 *     $rows = [ListingSpreadsheet::row(['2026-03-15', '0045', 1000.5])];
 *     $spreadsheet = (new ListingSpreadsheet($issuer, 'Comprobantes anulados', 'Del 01/01/2026 al 31/03/2026', $columns, $rows, '12/12/2026 10:30', totals: ['label' => 'TOTAL', 'values' => [2 => 1000.5]], logoPath: Branding::logoPath()))->build();
 */
final readonly class ListingSpreadsheet
{
    /** Left-aligned text, wrapped. */
    public const string TEXT = 'text';

    /** Centered text: codes, document numbers, identifiers. */
    public const string CODE = 'code';

    /** A whole number, centered; anything else is written as text. */
    public const string NUMBER = 'number';

    public const string AMOUNT = 'amount';

    /** A fraction (0.25), shown as 25.00 %. */
    public const string PERCENT = 'percent';

    public const string DATE = 'date';

    /** A band over the rows that follow (e.g. the account of a ledger). */
    public const string GROUP = 'group';

    /** A bold row closing a group. */
    public const string SUBTOTAL = 'subtotal';

    /** A row in grey text (e.g. an annulled document). */
    public const string MUTED = 'muted';

    /** A striped row in bold (e.g. a Mayor account among the auxiliary ones). */
    public const string BOLD = 'bold';

    public const int HEADER_ROW = 6;

    public const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    private const string DATE_FORMAT = 'dd/mm/yyyy';

    private const string PERCENT_FORMAT = '0.00 %';

    /**
     * @param  string  $title  the listing's name, printed in capitals
     * @param  string  $subtitle  the filters (e.g. "Del 01/01/2026 al 31/03/2026"); the generation time follows it
     * @param  list<array{title: string, width: float|int, type?: string}>  $columns
     * @param  list<array{cells: list<string|int|float|null>, kind: string, indents?: array<int, int>}>  $rows  see row()
     * @param  array{label: string, values: array<int, string|int|float>}|null  $totals  column index => value; the label spans the columns before the first value
     * @param  list<string>  $notes  lines in italics under the totals
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     * @param  string  $sheetName  the worksheet tab (at most 31 characters)
     */
    public function __construct(
        private Issuer $issuer,
        private string $title,
        private string $subtitle,
        private array $columns,
        private array $rows,
        private string $generatedAt,
        private ?array $totals = null,
        private array $notes = [],
        private string $logoPath = '',
        private string $sheetName = 'Listado',
        private string $subject = '',
    ) {
    }

    /**
     * A row of the listing: one cell per column, or a single cell for a
     * group band that spans the whole width.
     *
     * @param  list<string|int|float|null>  $cells
     * @param  string  $kind  '' for a plain row, or GROUP, SUBTOTAL, MUTED or BOLD
     * @param  array<int, int>  $indents  column index => indentation level of that cell (e.g. the depth of an account in a tree)
     * @return array{cells: list<string|int|float|null>, kind: string, indents?: array<int, int>}
     */
    public static function row(array $cells, string $kind = '', array $indents = []): array
    {
        $indents = array_filter($indents, fn (int $level): bool => $level > 0);

        return ['cells' => array_values($cells), 'kind' => $kind] + ($indents === [] ? [] : ['indents' => $indents]);
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle($this->title)
            ->setSubject($this->subject);
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $this->sheetName), 0, 31));
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->footing($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    private function heading(Worksheet $sheet): void
    {
        $last = $this->lastColumn();
        $subtitle = implode('   ·   ', array_filter([$this->subtitle, 'Generado el '.$this->generatedAt]));
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => [mb_strtoupper($this->title), 12, true, Palette::PRIMARY],
            4 => [$subtitle, 9, false, Palette::MUTED],
        ];
        $from = count($this->columns) > 1 ? 'B' : 'A';
        foreach ($lines as $row => [$text, $size, $bold, $color]) {
            if ($from !== $last) {
                $sheet->mergeCells("{$from}{$row}:{$last}{$row}");
            }
            $sheet->setCellValueExplicit("{$from}{$row}", $text, DataType::TYPE_STRING);
            $sheet->getStyle("{$from}{$row}")->getFont()->setSize($size)->setBold($bold)->getColor()->setRGB(self::hex($color));
            $sheet->getStyle("{$from}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight($row === 1 ? 22 : 17);
        }
        $sheet->getStyle("{$from}4")->getFont()->setItalic(true);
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
        foreach ($this->columns as $index => $column) {
            $sheet->setCellValueExplicit(self::column($index).$header, $column['title'], DataType::TYPE_STRING);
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
        $last = $this->lastColumn();
        $row = self::HEADER_ROW;
        $stripe = 0;
        foreach ($this->rows as $record) {
            $row++;
            $kind = $record['kind'];
            $cells = $record['cells'];

            if ($kind === self::GROUP && count($cells) === 1) {
                $sheet->mergeCells("A{$row}:{$last}{$row}");
                $sheet->setCellValueExplicit("A{$row}", (string) $cells[0], DataType::TYPE_STRING);
            } else {
                foreach ($this->columns as $index => $column) {
                    $this->write($sheet, self::column($index).$row, $column['type'] ?? self::TEXT, $cells[$index] ?? null);
                }
                foreach ($record['indents'] ?? [] as $index => $level) {
                    $sheet->getStyle(self::column($index).$row)->getAlignment()->setIndent($level);
                }
            }

            $style = $sheet->getStyle("A{$row}:{$last}{$row}");
            if ($kind === self::GROUP || $kind === self::SUBTOTAL) {
                $stripe = 0;
                $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
                if ($kind === self::SUBTOTAL) {
                    $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::PRIMARY));
                }

                continue;
            }
            if ($stripe++ % 2 === 1) {
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
            if ($kind === self::MUTED) {
                $style->getFont()->getColor()->setRGB(self::hex(Palette::MUTED));
            }
            if ($kind === self::BOLD) {
                $style->getFont()->setBold(true);
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            foreach ($this->columns as $index => $column) {
                $range = self::column($index).$first.':'.self::column($index).$row;
                $this->formatColumn($sheet, $range, $column['type'] ?? self::TEXT);
            }
        }

        return $row;
    }

    private function footing(Worksheet $sheet, int $lastRow): void
    {
        $last = $this->lastColumn();
        $row = $lastRow;

        if ($this->totals !== null) {
            $row++;
            $values = $this->totals['values'];
            $firstValue = $values === [] ? count($this->columns) : min(array_keys($values));
            $labelEnd = self::column(max(0, $firstValue - 1));
            if ($labelEnd !== 'A') {
                $sheet->mergeCells("A{$row}:{$labelEnd}{$row}");
            }
            $sheet->setCellValueExplicit("A{$row}", $this->totals['label'], DataType::TYPE_STRING);
            foreach ($values as $index => $value) {
                $type = $this->columns[$index]['type'] ?? self::TEXT;
                $cell = self::column($index).$row;
                $this->write($sheet, $cell, $type, $value);
                $this->formatColumn($sheet, $cell, $type);
            }
            $style = $sheet->getStyle("A{$row}:{$last}{$row}");
            $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
            $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
            $sheet->getRowDimension($row)->setRowHeight(22);
        }

        foreach ($this->notes as $note) {
            $row++;
            if ($last !== 'A') {
                $sheet->mergeCells("A{$row}:{$last}{$row}");
            }
            $sheet->setCellValueExplicit("A{$row}", $note, DataType::TYPE_STRING);
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::hex(Palette::MUTED));
        }
    }

    private function layout(Worksheet $sheet, int $lastRow): void
    {
        $header = self::HEADER_ROW;
        foreach ($this->columns as $index => $column) {
            $sheet->getColumnDimension(self::column($index))->setWidth((float) $column['width']);
        }
        IssuerRow::write($sheet, $this->issuer, count($this->columns) > 1 ? 'B' : 'A', $this->lastColumn());
        $sheet->freezePane('A'.($header + 1));
        if ($lastRow > $header) {
            $sheet->setAutoFilter("A{$header}:".$this->lastColumn().$lastRow);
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

    private function write(Worksheet $sheet, string $cell, string $type, string|int|float|null $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        switch ($type) {
            case self::AMOUNT:
            case self::PERCENT:
                if (is_numeric($value)) {
                    $sheet->setCellValueExplicit($cell, round((float) $value, $type === self::PERCENT ? 6 : 2), DataType::TYPE_NUMERIC);

                    return;
                }
                break;
            case self::NUMBER:
                if (is_int($value) || preg_match('/^-?\d{1,15}$/', (string) $value) === 1) {
                    $sheet->setCellValueExplicit($cell, (int) $value, DataType::TYPE_NUMERIC);

                    return;
                }
                break;
            case self::DATE:
                $date = self::excelDate((string) $value);
                if ($date !== null) {
                    $sheet->setCellValueExplicit($cell, $date, DataType::TYPE_NUMERIC);

                    return;
                }
                break;
        }

        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
    }

    private function formatColumn(Worksheet $sheet, string $range, string $type): void
    {
        $style = $sheet->getStyle($range);
        match ($type) {
            self::AMOUNT => $style->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT),
            self::PERCENT => $style->getNumberFormat()->setFormatCode(self::PERCENT_FORMAT),
            self::DATE => $style->getNumberFormat()->setFormatCode(self::DATE_FORMAT),
            default => null,
        };
        match ($type) {
            self::CODE, self::NUMBER, self::DATE => $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER),
            self::TEXT => $style->getAlignment()->setWrapText(true),
            default => null,
        };
    }

    /**
     * The Excel serial of a Y-m-d (or Y-m-d H:i:s) or d/m/Y date, or null
     * when the text is not one.
     */
    private static function excelDate(string $value): ?float
    {
        $value = trim($value);
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $parts) === 1) {
            $value = sprintf('%04d-%02d-%02d', $parts[3], $parts[2], $parts[1]);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return (float) Date::formattedPHPToExcel((int) $parts[1], (int) $parts[2], (int) $parts[3]);
    }

    private function lastColumn(): string
    {
        return self::column(max(0, count($this->columns) - 1));
    }

    private static function column(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index + 1);
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
