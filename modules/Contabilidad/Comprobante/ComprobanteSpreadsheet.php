<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Spreadsheet\IssuerRow;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel of a stored accounting voucher, in the interface palette: the
 * entity (with its logo), the title, the voucher's type, number, date,
 * status and concept on top, then one striped row per line with the codes
 * and names apart and the amounts as numbers, and the totals at the bottom.
 * The header row is frozen and filterable, and the sheet prints landscape,
 * one page wide.
 *
 *     $spreadsheet = (new ComprobanteSpreadsheet($issuer, $export, '11/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class ComprobanteSpreadsheet
{
    public const int HEADER_ROW = 8;

    private const string LAST_COLUMN = 'H';

    /** Column => [title, width]. */
    private const array COLUMNS = [
        'A' => ['Cuenta', 14],
        'B' => ['Nombre cuenta', 36],
        'C' => ['Tercero', 14],
        'D' => ['Nombre tercero', 36],
        'E' => ['Centro de costo', 24],
        'F' => ['Detalle', 44],
        'G' => ['Débito', 18],
        'H' => ['Crédito', 18],
    ];

    private const string AMOUNT_FORMAT = '#,##0.00;[Red]-#,##0.00';

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ComprobanteExport $export,
        private string $generatedAt = '',
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle('Comprobante contable')
            ->setSubject('Contabilidad')
            ->setCategory('Comprobante contable');
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::hex(Palette::TEXT));
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Comprobante');
        $sheet->setShowGridlines(false);

        $this->heading($sheet);
        $lastRow = $this->body($sheet);
        $this->totals($sheet, $lastRow);
        $this->layout($sheet, $lastRow);

        return $spreadsheet;
    }

    /**
     * The voucher's type, number, date and status.
     */
    public function subtitle(): string
    {
        $header = $this->export->header;

        return implode('   ·   ', [
            trim("{$header->type} - {$this->export->typeName}", ' -'),
            "Número {$header->number}",
            'Fecha '.$this->export->displayDate(),
            $this->export->statusLabel(),
        ]);
    }

    private function heading(Worksheet $sheet): void
    {
        $last = self::LAST_COLUMN;
        $lines = [
            1 => [$this->issuer->name, 14, true, Palette::HEADER_TEXT],
            2 => ['NIT '.$this->issuer->taxId, 10, false, Palette::MUTED],
            3 => ['COMPROBANTE CONTABLE', 12, true, Palette::PRIMARY],
            4 => [$this->subtitle(), 9, false, Palette::MUTED],
            5 => [$this->export->header->concept, 9, false, Palette::TEXT],
            6 => [$this->generatedAt !== '' ? 'Generado el '.$this->generatedAt : '', 9, false, Palette::MUTED],
        ];
        foreach ($lines as $row => [$text, $size, $bold, $color]) {
            $sheet->mergeCells("B{$row}:{$last}{$row}");
            $sheet->setCellValueExplicit("B{$row}", $text, DataType::TYPE_STRING);
            $sheet->getStyle("B{$row}")->getFont()->setSize($size)->setBold($bold)->getColor()->setRGB(self::hex($color));
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getRowDimension($row)->setRowHeight($row === 1 ? 22 : 16);
        }
        $sheet->getStyle('B4')->getFont()->setItalic(true);
        $sheet->getStyle('B6')->getFont()->setItalic(true);
        $sheet->getStyle("A6:{$last}6")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));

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
        foreach ($this->export->lines as $index => $line) {
            $row++;
            $costCenter = $line->costCenterName === null ? $line->costCenter : $line->costCenter.' - '.$line->costCenterName;
            $texts = ['A' => $line->account, 'B' => $line->accountName ?? '', 'C' => $line->thirdParty, 'D' => $line->thirdPartyName ?? '', 'E' => $costCenter, 'F' => $line->detail];
            foreach ($texts as $column => $text) {
                $sheet->setCellValueExplicit("{$column}{$row}", $text, DataType::TYPE_STRING);
            }
            $sheet->setCellValueExplicit("G{$row}", (float) $line->debit, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("H{$row}", (float) $line->credit, DataType::TYPE_NUMERIC);

            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::STRIPE));
            }
        }

        if ($row > self::HEADER_ROW) {
            $first = self::HEADER_ROW + 1;
            $sheet->getStyle("A{$first}:{$last}{$row}")->getBorders()->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::hex(Palette::BORDER));
            $sheet->getStyle("G{$first}:H{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
            $sheet->getStyle("B{$first}:F{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$first}:{$last}{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        return $row;
    }

    private function totals(Worksheet $sheet, int $lastRow): void
    {
        $last = self::LAST_COLUMN;
        $row = $lastRow + 1;

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->setCellValue("A{$row}", 'TOTALES');
        $sheet->setCellValueExplicit("G{$row}", round($this->export->totalDebit(), 2), DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit("H{$row}", round($this->export->totalCredit(), 2), DataType::TYPE_NUMERIC);

        $style = $sheet->getStyle("A{$row}:{$last}{$row}");
        $style->getFont()->setBold(true)->getColor()->setRGB(self::hex(Palette::HEADER_TEXT));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::hex(Palette::HEADER_FILL));
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::hex(Palette::PRIMARY));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $sheet->getStyle("G{$row}:H{$row}")->getNumberFormat()->setFormatCode(self::AMOUNT_FORMAT);
        $sheet->getRowDimension($row)->setRowHeight(22);

        $count = count($this->export->lines);
        $row++;
        $sheet->mergeCells("A{$row}:{$last}{$row}");
        $sheet->setCellValue("A{$row}", $count === 1 ? '1 línea' : "{$count} líneas");
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::hex(Palette::MUTED));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
    }

    private function layout(Worksheet $sheet, int $lastRow): void
    {
        $header = self::HEADER_ROW;
        foreach (self::COLUMNS as $column => [, $width]) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        IssuerRow::write($sheet, $this->issuer, 'B', self::LAST_COLUMN);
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
