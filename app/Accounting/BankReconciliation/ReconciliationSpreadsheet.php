<?php

declare(strict_types=1);

namespace App\Accounting\BankReconciliation;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel of the Conciliación bancaria screen, laid out as the legacy
 * ConciliacionExportController::exportExcel() wrote it: the period, the
 * account and the balances in rows 1 to 8, then the not reconciled vouchers
 * (unless the "Exportar conciliados" switch is on) from row 9 and the
 * reconciled ones (with the switch on, or for "Exportar Excel Todos") after
 * them, each section with its totals.
 */
final readonly class ReconciliationSpreadsheet
{
    public const string FILE_NAME = 'conciliacion_bancaria.xlsx';

    private const string LABEL_FILL = '3399cc';

    private const string HEADER_FILL = '99ddff';

    private const string TITLE_FILL = 'C8C8C8';

    /** The label cells of rows 3 to 8, in the label fill and white bold type. */
    private const array LABEL_CELLS = ['A3', 'A4', 'A5', 'A6:J6', 'A7', 'D7', 'H7', 'H5', 'F3', 'F4', 'F5', 'F6', 'F7', 'A8', 'F8', 'H8'];

    private const array WHITE_BOLD_CELLS = ['A3', 'A4', 'A5', 'A6', 'A7', 'A8', 'A9', 'F3', 'F4', 'F5', 'F6', 'F7', 'F8', 'H5', 'H7', 'H8', 'D7'];

    private const array COLUMNS = ['Id', 'Fecha', 'Nombre comprobante', 'Nro', 'C.C', 'Tercero', 'Detalle', 'Fecha de conciliación', 'Débito', 'Crédito'];

    public function __construct(private ReconciliationExport $export)
    {
    }

    public function build(): Spreadsheet
    {
        $export = $this->export;
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setLastModifiedBy('IDEAL 10')
            ->setTitle('Conciliación bancaria')
            ->setSubject('Contabilidad')
            ->setCategory('reportes');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getStyle('A:J')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);

        foreach (['A1:J1', 'A2:J2', 'A3:D3', 'E3:J3', 'A4:D4', 'E4:J4', 'A5:D5', 'H5:I5', 'A6:E6', 'F6:J6', 'A7:B7', 'H7:I7', 'A8:D8', 'H8:I8'] as $range) {
            $sheet->mergeCells($range);
        }
        $cells = [
            'A1' => 'CONTABILIDAD',
            'A2' => 'CONCILIACIÓN BANCARIA',
            'A3' => 'Fecha',
            'A4' => 'Cuenta',
            'A5' => 'Saldo extracto bancario',
            'F5' => 'Saldo I',
            'H5' => 'Saldo F',
            'A6' => 'No conciliados',
            'F6' => 'Conciliados',
            'A7' => 'Débito',
            'D7' => 'Crédito',
            'F7' => 'Débito',
            'H7' => 'Crédito',
            'A8' => 'Saldo extracto calculado',
            'F8' => 'Diferencia',
            'H8' => 'Estado',
            'E3' => $export->periodLabel(),
            'E4' => $export->account.'-'.$export->accountName,
            'E5' => $export->statementBalance,
            'G5' => $export->openingBalance,
            'J5' => $export->closingBalance,
            'C7' => $export->pendingDebit,
            'E7' => $export->pendingCredit,
            'G7' => $export->reconciledDebit,
            'J7' => $export->reconciledCredit,
            'E8' => $export->calculatedStatementBalance,
            'G8' => $export->difference,
            'J8' => $export->statusLabel(),
        ];
        foreach ($cells as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        foreach (self::LABEL_CELLS as $range) {
            $this->fill($sheet, $range, self::LABEL_FILL);
        }
        $this->fill($sheet, 'A1', self::TITLE_FILL);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setName('Verdana')->setSize(10)->getColor()->setRGB('000000');
        foreach (['A1:A2', 'A6', 'F6'] as $range) {
            $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->getStyle('A10:J10')->getFont()->setBold(true);
        for ($row = 1; $row <= 8; $row++) {
            $this->border($sheet, "A{$row}:J{$row}");
        }
        foreach (self::WHITE_BOLD_CELLS as $cell) {
            $sheet->getStyle($cell)->getFont()->setBold(true)->getColor()->setRGB('ffffff');
        }

        $row = 11;
        $pending = $export->pendingSection();
        if ($pending !== []) {
            $sheet->mergeCells('A9:J9');
            $sheet->setCellValue('A9', 'No conciliados');
            $this->fill($sheet, 'A9', self::LABEL_FILL);
            $this->fill($sheet, 'A10:K10', self::HEADER_FILL);
            $sheet->getStyle('A10:K10')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->border($sheet, 'A9:J9');
            $this->border($sheet, 'A10:J10');
            $sheet->fromArray(self::COLUMNS, null, 'A10');
            $row = $this->entries($sheet, $pending, $row) + 1;
        }

        $reconciled = $export->reconciledSection($export->includeAll);
        if ($reconciled !== []) {
            $sheet->mergeCells("A{$row}:J{$row}");
            $sheet->setCellValue("A{$row}", 'Conciliados');
            $sheet->getStyle("A{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->fill($sheet, "A{$row}", self::LABEL_FILL);
            $this->border($sheet, "A{$row}:J{$row}");
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB('ffffff');
            $row++;
            $this->fill($sheet, "A{$row}:J{$row}", self::HEADER_FILL);
            $sheet->getStyle("A{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->fromArray(self::COLUMNS, null, "A{$row}");
            $this->entries($sheet, $reconciled, $row + 1);
        }

        foreach (['B' => 20, 'I' => 20, 'F' => 50, 'G' => 50, 'H' => 50, 'C' => 50] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        return $spreadsheet;
    }

    /**
     * Writes the vouchers from $row and their totals after them.
     *
     * @param  list<ReconciliationEntry>  $entries
     * @return int the row of the totals
     */
    private function entries(Worksheet $sheet, array $entries, int $row): int
    {
        $debit = $credit = 0.0;
        foreach ($entries as $entry) {
            $debit += $entry->debit;
            $credit += $entry->credit;
            $texts = [
                $entry->lineId, ReconciliationEntry::displayDate($entry->date), $entry->voucherTypeName, $entry->voucherNumber,
                $entry->costCenter, $entry->thirdPartyName, $entry->concept, $entry->reconciliationDate,
            ];
            foreach ($texts as $position => $text) {
                $sheet->setCellValueExplicit(chr(ord('A') + $position).$row, $text, DataType::TYPE_STRING);
            }
            $sheet->setCellValueExplicit("I{$row}", $entry->debit, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("J{$row}", $entry->credit, DataType::TYPE_NUMERIC);
            $this->border($sheet, "A{$row}:J{$row}");
            $row++;
        }

        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", 'Total');
        $sheet->setCellValue("I{$row}", $debit);
        $sheet->setCellValue("J{$row}", $credit);
        $this->fill($sheet, "A{$row}:G{$row}", self::HEADER_FILL);
        $this->border($sheet, "A{$row}:J{$row}");

        return $row;
    }

    private function fill(Worksheet $sheet, string $range, string $color): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
    }

    private function border(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF000000');
    }
}
