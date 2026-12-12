<?php

declare(strict_types=1);

namespace App\Accounting\ChartOfAccounts;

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
 * The Excel of Catálogo de cuentas NICSP › Buscar, in the interface palette:
 * the entity (with its logo), the title and the filters on top, then one
 * striped row per account the search finds, the Mayor accounts in bold and
 * the inactive ones in grey with their status in red, and the number of
 * accounts at the bottom. The header row is frozen and filterable, and the
 * sheet prints landscape, one page wide.
 *
 *     $spreadsheet = (new ChartOfAccountsSpreadsheet($issuer, $filters, $accounts, '11/12/2026 10:30', $logoPath))->build();
 */
final readonly class ChartOfAccountsSpreadsheet
{
    public const string FILE_NAME = 'catalogo_cuentas_contables.xlsx';

    public const int HEADER_ROW = 6;

    private const string LAST_COLUMN = 'E';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Número cuenta', 16],
        'B' => ['Descripción', 62],
        'C' => ['Tipo cuenta', 14],
        'D' => ['Naturaleza', 14],
        'E' => ['Estado', 12],
    ];

    private const string INACTIVE_TEXT = 'B91C1C';

    private const string INACTIVE_FILL = 'FEE2E2';

    /**
     * @param  list<array{code: string, name: string, nature: string, type: string, status: string}>  $accounts  as ChartOfAccountsRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ChartOfAccountsFilters $filters,
        private array $accounts,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Catálogo de cuentas NICSP')->setSubject('Contabilidad');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Catálogo de cuentas');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['CATÁLOGO DE CUENTAS NICSP', 12, true, Palette::PRIMARY],
            4 => [$this->filters->filterLabel().'   ·   Generado el '.$this->generatedAt, 9, false, Palette::MUTED],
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
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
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
        foreach ($this->accounts as $index => $account) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", $account['code'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $account['name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $account['type'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $account['nature'], DataType::TYPE_STRING);

            $isActive = $account['status'] === 'S';
            $sheet->setCellValueExplicit("E{$row}", ChartOfAccountsFilters::statusLabel($account['status']), DataType::TYPE_STRING);
            $status = $sheet->getStyle("E{$row}");
            $status->getFont()->setBold(true)->getColor()->setRGB($isActive ? self::hex(Palette::HEADER_TEXT) : self::INACTIVE_TEXT);
            $status->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($isActive ? self::hex(Palette::HEADER_FILL) : self::INACTIVE_FILL);

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
            if (strcasecmp(rtrim($account['type']), 'Mayor') === 0) {
                $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
            }
            if (! $isActive) {
                $sheet->getStyle("A{$row}:D{$row}")->getFont()->getColor()->setRGB(self::hex(Palette::MUTED));
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("C{$first}:{$last}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$first}:B{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * How many accounts the search found, under the rows.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $row = $lastRow + 1;
        $count = count($this->accounts);

        $sheet->mergeCells("A{$row}:{$last}{$row}");
        $sheet->setCellValue("A{$row}", $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS");
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
        $sheet->getRowDimension($row)->setRowHeight(22);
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

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
