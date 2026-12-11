<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Treasury\BankChange\ReceiptType;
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
 * The Excel of the Recibo de caja Buscar screen (teso-buscarecibocaja.php),
 * in the interface palette: the entity (with its logo), the title and the
 * filters on top, then one striped row per receipt with its taxpayer, address,
 * value and status (the annulled and reversed ones in grey), and the totals of
 * the others at the bottom. Every receipt of the search is listed, not only
 * the page on screen. The header row is frozen and filterable, and the sheet
 * prints landscape, one page wide.
 *
 *     $spreadsheet = (new CashReceiptSpreadsheet($issuer, $search, $rows, '11/12/2026 10:30'))->build();
 */
final readonly class CashReceiptSpreadsheet
{
    public const string FILE_NAME = 'recibos_caja.xlsx';

    public const int HEADER_ROW = 6;

    private const string LAST_COLUMN = 'J';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Recibo', 11],
        'B' => ['Fecha', 12],
        'C' => ['Tipo', 18],
        'D' => ['Documento', 15],
        'E' => ['Contribuyente', 32],
        'F' => ['Dirección', 26],
        'G' => ['Concepto', 46],
        'H' => ['Valor', 16],
        'I' => ['N° liquidación', 13],
        'J' => ['Estado', 12],
    ];

    /** Status => label; any other status is shown as it is stored. */
    private const array STATUSES = ['S' => 'Activo', 'P' => 'Pago', 'N' => 'Anulado', 'R' => 'Reversado'];

    /** The statuses left out of the totals. */
    private const array VOID_STATUSES = ['N', 'R'];

    private const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    private const string ANNULLED_TEXT = 'B91C1C';

    private const string ANNULLED_FILL = 'FEE2E2';

    /**
     * @param  list<array{number: string, concept: string, date: string, third_party: string, third_party_name: string, address: string, value: float, settlement: string, type: string, type_label: string, status: string}>  $rows  as CashReceiptRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private CashReceiptSearch $search,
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
            ->setTitle('Recibos de caja')
            ->setSubject('Tesorería');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Recibos de caja');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    /**
     * What the rows were searched by: the number, the dates (only when both
     * were given, as they only filter then) and the type.
     */
    public function filterLabel(): string
    {
        $filters = [];
        if ($this->search->number !== '') {
            $filters[] = 'Recibo: '.$this->search->number;
        }
        if ($this->search->hasDateRange()) {
            $filters[] = 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo);
        }
        if ($this->search->type !== '') {
            $filters[] = 'Tipo: '.ReceiptType::labelOf($this->search->type);
        }

        return $filters === [] ? 'Sin filtros' : implode('   ·   ', $filters);
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['RECIBOS DE CAJA', 12, true, Palette::PRIMARY],
            4 => [$this->filterLabel().'   ·   Generado el '.$this->generatedAt, 9, false, Palette::MUTED],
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
        foreach ($this->rows as $index => $receipt) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", (int) $receipt['number'], DataType::TYPE_NUMERIC);
            $date = Date::stringToExcel($receipt['date']);
            if ($date === false) {
                $sheet->setCellValueExplicit("B{$row}", $receipt['date'], DataType::TYPE_STRING);
            } else {
                $sheet->setCellValueExplicit("B{$row}", $date, DataType::TYPE_NUMERIC);
            }
            $sheet->setCellValueExplicit("C{$row}", $receipt['type_label'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $receipt['third_party'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", $receipt['third_party_name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", $receipt['address'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", $receipt['concept'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$row}", round($receipt['value'], 2), DataType::TYPE_NUMERIC);
            if (is_numeric($receipt['settlement'])) {
                $sheet->setCellValueExplicit("I{$row}", (int) $receipt['settlement'], DataType::TYPE_NUMERIC);
            } else {
                $sheet->setCellValueExplicit("I{$row}", $receipt['settlement'], DataType::TYPE_STRING);
            }

            $isVoid = in_array($receipt['status'], self::VOID_STATUSES, true);
            $sheet->setCellValue("J{$row}", self::statusLabel($receipt['status']));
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
            $sheet->getStyle("H{$first}:H{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            foreach (['A', 'B', 'D', 'I', 'J'] as $column) {
                $sheet->getStyle("{$column}{$first}:{$column}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->getStyle("E{$first}:G{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * The sum of the receipts that are not annulled or reversed, and how many
     * are, under the rows. A formula, so it follows the rows if the user
     * edits them.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $first = self::HEADER_ROW + 1;
        $row = $lastRow + 1;
        $void = count(array_filter($this->rows, fn (array $receipt): bool => in_array($receipt['status'], self::VOID_STATUSES, true)));
        $counted = count($this->rows) - $void;

        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", $counted === 1 ? 'TOTAL 1 RECIBO' : "TOTAL {$counted} RECIBOS");
        $formula = $lastRow < $first
            ? '=0'
            : "=SUMIFS(H{$first}:H{$lastRow},\$J\${$first}:\$J\${$lastRow},\"<>Anulado\",\$J\${$first}:\$J\${$lastRow},\"<>Reversado\")";
        $sheet->setCellValueExplicit("H{$row}", $formula, DataType::TYPE_FORMULA);
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);

        if ($void > 0) {
            $row++;
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", $void === 1 ? '1 recibo anulado o reversado, fuera del total' : "{$void} recibos anulados o reversados, fuera del total");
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
        $parts = explode('-', $date);

        return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : $date;
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function hex(array $rgb): string
    {
        return sprintf('%02X%02X%02X', ...$rgb);
    }
}
