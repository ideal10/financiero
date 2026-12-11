<?php

declare(strict_types=1);

namespace App\Treasury\GoodsAndServices;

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
 * The Excel of the Liquidación bienes y servicios Buscar screen, in the
 * interface palette: the entity (with its logo), the title and the filters on
 * top, then one striped row per settlement (the annulled ones in grey) with its amounts, its receipt and
 * its status, and the totals of the active settlements at the bottom. The
 * header row is frozen and filterable, and the sheet prints landscape, one
 * page wide.
 *
 *     $spreadsheet = (new SettlementSpreadsheet($issuer, $search, $rows, '11/12/2026 10:30'))->build();
 */
final readonly class SettlementSpreadsheet
{
    public const string FILE_NAME = 'liquidaciones_bienes_servicios.xlsx';

    public const int HEADER_ROW = 6;

    private const string LAST_COLUMN = 'K';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Código', 11],
        'B' => ['Fecha', 12],
        'C' => ['Documento', 15],
        'D' => ['Contribuyente', 34],
        'E' => ['Concepto', 46],
        'F' => ['Valor', 16],
        'G' => ['IVA', 14],
        'H' => ['Total', 16],
        'I' => ['Retenciones', 14],
        'J' => ['N° recaudo', 12],
        'K' => ['Estado', 11],
    ];

    private const array AMOUNT_COLUMNS = ['F' => 'value', 'G' => 'vat', 'H' => 'total', 'I' => 'withholdings'];

    private const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    private const string ANNULLED_TEXT = 'B91C1C';

    private const string ANNULLED_FILL = 'FEE2E2';

    /**
     * @param  list<array{number: string, third_party: string, third_party_name: string, date: string, concept: string, value: float, vat: float, total: float, withholdings: float, receipt: string, status: string}>  $rows  as SettlementRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private SettlementSearch $search,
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
            ->setTitle('Liquidación bienes y servicios')
            ->setSubject('Tesorería');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Liquidaciones');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    /**
     * What the rows were searched by: the code, the concept or the dates.
     */
    public function filterLabel(): string
    {
        return match (true) {
            $this->search->number !== '' => 'Código: '.$this->search->number,
            $this->search->concept !== '' => 'Concepto: '.$this->search->concept,
            default => 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo),
        };
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['LIQUIDACIÓN BIENES Y SERVICIOS', 12, true, Palette::PRIMARY],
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
        foreach ($this->rows as $index => $settlement) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", (int) $settlement['number'], DataType::TYPE_NUMERIC);
            $date = Date::stringToExcel($settlement['date']);
            if ($date === false) {
                $sheet->setCellValueExplicit("B{$row}", $settlement['date'], DataType::TYPE_STRING);
            } else {
                $sheet->setCellValueExplicit("B{$row}", $date, DataType::TYPE_NUMERIC);
            }
            $sheet->setCellValueExplicit("C{$row}", $settlement['third_party'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $settlement['third_party_name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", $settlement['concept'], DataType::TYPE_STRING);
            foreach (self::AMOUNT_COLUMNS as $column => $key) {
                $sheet->setCellValueExplicit("{$column}{$row}", round($settlement[$key], 2), DataType::TYPE_NUMERIC);
            }
            if ($settlement['receipt'] !== '0' && $settlement['receipt'] !== '') {
                $sheet->setCellValueExplicit("J{$row}", (int) $settlement['receipt'], DataType::TYPE_NUMERIC);
            }

            $isActive = $settlement['status'] === 'S';
            $sheet->setCellValue("K{$row}", $isActive ? 'Activa' : 'Anulada');
            $status = $sheet->getStyle("K{$row}");
            $status->getFont()->setBold(true)->getColor()->setRGB($isActive ? self::hex(Palette::HEADER_TEXT) : self::ANNULLED_TEXT);
            $status->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($isActive ? self::hex(Palette::HEADER_FILL) : self::ANNULLED_FILL);

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:J{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
            if (! $isActive) {
                $sheet->getStyle("A{$row}:J{$row}")->getFont()->getColor()->setRGB(self::hex(Palette::MUTED));
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("B{$first}:B{$row}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $sheet->getStyle("F{$first}:I{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            foreach (['A', 'B', 'C', 'J', 'K'] as $column) {
                $sheet->getStyle("{$column}{$first}:{$column}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->getStyle("D{$first}:E{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    /**
     * The sums of the active settlements and how many were annulled, under
     * the rows. Formulas, so they follow the rows if the user edits them.
     */
    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $first = self::HEADER_ROW + 1;
        $row = $lastRow + 1;
        $active = count(array_filter($this->rows, fn (array $settlement): bool => $settlement['status'] === 'S'));
        $annulled = count($this->rows) - $active;

        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", $active === 1 ? 'TOTAL 1 LIQUIDACIÓN ACTIVA' : "TOTAL {$active} LIQUIDACIONES ACTIVAS");
        foreach (array_keys(self::AMOUNT_COLUMNS) as $column) {
            $formula = $lastRow < $first ? '=0' : "=SUMIF(\$K\${$first}:\$K\${$lastRow},\"Activa\",{$column}{$first}:{$column}{$lastRow})";
            $sheet->setCellValueExplicit("{$column}{$row}", $formula, DataType::TYPE_FORMULA);
        }
        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("F{$row}:I{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);

        if ($annulled > 0) {
            $row++;
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", $annulled === 1 ? '1 liquidación anulada, fuera de los totales' : "{$annulled} liquidaciones anuladas, fuera de los totales");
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
