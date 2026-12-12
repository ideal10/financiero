<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

use App\Pdf\Issuer;
use App\Pdf\Palette;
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
 * The Excel of Radicar destino de compra › Buscar, in the interface palette:
 * the entity (with its logo), the title and the filters on top, then one
 * striped row per filing with the columns of the legacy export (code, date,
 * RP, fiscal year, contract, third party, purpose, value and status; the
 * annulled and reversed ones in grey), and the total of the active ones at
 * the bottom. Every filing of the search is listed, not only the page on
 * screen. The header row is frozen and filterable, and the sheet prints
 * landscape, one page wide.
 *
 *     $spreadsheet = (new PurchaseDestinationSpreadsheet($issuer, $search, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class PurchaseDestinationSpreadsheet
{
    public const string FILE_NAME = 'listado_radicar_destino_compra.xlsx';

    public const int HEADER_ROW = 6;

    private const string LAST_COLUMN = 'J';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Código radicado', 11],
        'B' => ['Fecha', 12],
        'C' => ['RP', 9],
        'D' => ['Vigencia', 9],
        'E' => ['Número contrato', 13],
        'F' => ['Cédula / Nit', 15],
        'G' => ['Tercero', 32],
        'H' => ['Objeto', 60],
        'I' => ['Valor', 17],
        'J' => ['Estado', 12],
    ];

    private const string ACTIVE = 'S';

    private const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    private const string ANNULLED_TEXT = 'B91C1C';

    private const string ANNULLED_FILL = 'FEE2E2';

    /**
     * @param  list<array{id: string, date: string, budget_commitment: string, fiscal_year: string, contract: string, third_party: string, third_party_name: string, purpose: string, value: string, status: string}>  $rows  as PurchaseDestinationRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private PurchaseDestinationSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle('Radicar destino de compra')
            ->setSubject('Contabilidad');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Radicados');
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
            3 => ['RADICAR DESTINO DE COMPRA', 12, true, Palette::PRIMARY],
            4 => [$this->search->filterLabel().'   ·   Generado el '.$this->generatedAt, 9, false, Palette::MUTED],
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
        $sheet->getRowDimension($header)->setRowHeight(28);
    }

    /**
     * @return int the last row written (the header row when there are none)
     */
    private function body(Worksheet $sheet): int
    {
        $last = self::LAST_COLUMN;
        $row = self::HEADER_ROW;
        foreach ($this->rows as $index => $filing) {
            $row++;
            self::number($sheet, "A{$row}", $filing['id']);
            $date = Date::stringToExcel($filing['date']);
            if ($date === false) {
                $sheet->setCellValueExplicit("B{$row}", $filing['date'], DataType::TYPE_STRING);
            } else {
                $sheet->setCellValueExplicit("B{$row}", $date, DataType::TYPE_NUMERIC);
            }
            self::number($sheet, "C{$row}", $filing['budget_commitment']);
            self::number($sheet, "D{$row}", $filing['fiscal_year']);
            $sheet->setCellValueExplicit("E{$row}", $filing['contract'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", $filing['third_party'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", $filing['third_party_name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$row}", $filing['purpose'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("I{$row}", round((float) $filing['value'], 2), DataType::TYPE_NUMERIC);

            $isVoid = $filing['status'] !== self::ACTIVE;
            $sheet->setCellValue("J{$row}", PurchaseDestinationSearch::statusLabel($filing['status']));
            $status = $sheet->getStyle("J{$row}");
            $status->getFont()->setBold(true)->getColor()->setRGB($isVoid ? self::ANNULLED_TEXT : self::hex(Palette::HEADER_TEXT));
            $status->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($isVoid ? self::ANNULLED_FILL : self::hex(Palette::HEADER_FILL));

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:I{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
            if ($isVoid) {
                $sheet->getStyle("A{$row}:I{$row}")->getFont()->getColor()->setRGB(self::hex(Palette::MUTED));
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("B{$first}:B{$row}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $sheet->getStyle("I{$first}:I{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            foreach (['A', 'B', 'C', 'D', 'E', 'F', 'J'] as $column) {
                $sheet->getStyle("{$column}{$first}:{$column}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->getStyle("G{$first}:H{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * The sum of the active filings, and how many are not, under the rows. A
     * formula, so it follows the rows if the user edits them.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $first = self::HEADER_ROW + 1;
        $row = $lastRow + 1;
        $void = count(array_filter($this->rows, fn (array $filing): bool => $filing['status'] !== self::ACTIVE));
        $active = count($this->rows) - $void;

        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", $active === 1 ? 'TOTAL 1 RADICADO' : "TOTAL {$active} RADICADOS");
        $formula = $lastRow < $first ? '=0' : "=SUMIFS(I{$first}:I{$lastRow},\$J\${$first}:\$J\${$lastRow},\"Activo\")";
        $sheet->setCellValueExplicit("I{$row}", $formula, DataType::TYPE_FORMULA);
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("I{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);

        if ($void > 0) {
            $row++;
            $sheet->mergeCells("A{$row}:H{$row}");
            $sheet->setCellValue("A{$row}", $void === 1 ? '1 radicado anulado o reversado, fuera del total' : "{$void} radicados anulados o reversados, fuera del total");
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

    /**
     * Writes a whole number as a number and anything else as text.
     */
    private static function number(Worksheet $sheet, string $cell, string $value): void
    {
        if (preg_match('/^\d{1,15}$/', $value) === 1) {
            $sheet->setCellValueExplicit($cell, (int) $value, DataType::TYPE_NUMERIC);
        } else {
            $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
        }
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
