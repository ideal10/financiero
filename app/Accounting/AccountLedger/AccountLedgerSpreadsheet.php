<?php

declare(strict_types=1);

namespace App\Accounting\AccountLedger;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The account ledger in the two layouts the legacy screen exported:
 *
 * - build() as "Exportar Excel" (cont-auxiliarcuentaexcel_new.php): a title
 *   block, one row per entry and the totals;
 * - buildDetailed() as "Exportar Excel Ant" (cont-auxiliarcuentaexcel.php):
 *   every column, the account and the third party with their names.
 *
 * The running balances and totals go with the 14 significant digits the
 * legacy screen handed to its exports (AccountLedgerResult::exported()).
 */
final readonly class AccountLedgerSpreadsheet
{
    public const string FILE_NAME = 'Cont-auxiliar_cuenta.xls';

    public const string DETAILED_FILE_NAME = 'auxiliarcuentas.xls';

    /**
     * @param  string  $period  as the screen shows it ("2026-01-01 - 2026-03-31")
     */
    public function __construct(private Issuer $issuer, private AccountLedgerResult $ledger, private string $period)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = $this->spreadsheet('AUXILIAR CUENTA');
        $sheet = $spreadsheet->getActiveSheet();
        $titles = [$this->issuer->name, $this->issuer->taxId, 'Movimientos contables', $this->period, "{$this->ledger->account} - {$this->ledger->accountName}"];
        foreach ($titles as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:J{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setName('Arial')->setSize($row === 1 ? 16 : 12)->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle("A{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            if ($row < 5) {
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }
        $sheet->getStyle('A1:F5')->getFill()->setFillType('solid')->getStartColor()->setRGB('61CBF3');
        $sheet->getStyle('A5:J5')->getFill()->setFillType('solid')->getStartColor()->setRGB('4D93D9');
        $this->header($sheet, 6, ['FECHA', 'TIPO COMP', 'NO COMP', 'CC', 'TERCERO', 'DETALLE', 'SALDO ANT.', 'DEBITO', 'CREDITO', 'NUEVO SALDO'], '53A1CA');

        $row = 6;
        foreach ($this->ledger->entries as $entry) {
            $row++;
            $this->texts($sheet, $row, [$entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->costCenter, "{$entry->thirdParty} - {$entry->thirdPartyName}", $entry->detail]);
            $this->amounts($sheet, $row, 'G', [AccountLedgerResult::exported($entry->balanceBefore), $entry->debit, $entry->credit, AccountLedgerResult::exported($entry->balanceAfter)]);
            $sheet->getStyle("A{$row}:J{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        $row++;
        $totals = $this->ledger->exportedTotals();
        $sheet->setCellValueExplicit("F{$row}", 'Totales:', DataType::TYPE_STRING);
        $this->amounts($sheet, $row, 'G', array_values($totals));
        $sheet->getStyle("F{$row}:J{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle("A6:J{$row}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("G7:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A1:J{$row}")->applyFromArray(['borders' => [
            'left' => ['borderStyle' => Border::BORDER_THICK],
            'right' => ['borderStyle' => Border::BORDER_THICK],
        ]]);
        $this->autoSize($sheet, 'J');

        return $spreadsheet;
    }

    public function buildDetailed(): Spreadsheet
    {
        $spreadsheet = $this->spreadsheet('AUXILIAR CUENTAS');
        $sheet = $spreadsheet->getActiveSheet();
        foreach (["{$this->issuer->name} - {$this->issuer->taxId}", "MOVIMIENTOS CONTABLES - Periodo: {$this->period}"] as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:M{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB($row === 1 ? 'CCCCCC' : 'CCDDEE');
        }
        $this->header($sheet, 3, ['FECHA', 'TIPO COMPROBANTE', 'NO COMPROBANTE', 'CC', 'CUENTA', 'NOMBRE CUENTA', 'TERCERO', 'NOMBRE TERCERO', 'DETALLE', 'SALDO ANTERIOR', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'], '0066FF');

        $row = 3;
        foreach ($this->ledger->entries as $entry) {
            $row++;
            $this->texts($sheet, $row, [$entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->costCenter, $entry->account, $entry->accountName, $entry->thirdParty, $entry->thirdPartyName, $entry->detail]);
            $this->amounts($sheet, $row, 'J', [AccountLedgerResult::exported($entry->balanceBefore), $entry->debit, $entry->credit, AccountLedgerResult::exported($entry->balanceAfter)]);
        }
        $sheet->getStyle("A3:M{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $this->autoSize($sheet, 'M');

        return $spreadsheet;
    }

    private function spreadsheet(string $title): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Auxiliar por cuenta');
        $spreadsheet->getActiveSheet()->setTitle($title);

        return $spreadsheet;
    }

    /**
     * @param  list<string>  $labels
     */
    private function header(Worksheet $sheet, int $row, array $labels, string $fill): void
    {
        $sheet->fromArray($labels, null, "A{$row}");
        $range = 'A'.$row.':'.chr(ord('A') + count($labels) - 1).$row;
        $sheet->getStyle($range)->getFill()->setFillType('solid')->getStartColor()->setRGB($fill);
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THICK],
                'bottom' => ['borderStyle' => Border::BORDER_THICK],
                'left' => ['borderStyle' => Border::BORDER_THIN],
                'right' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
        ]);
    }

    /**
     * @param  list<string>  $values
     */
    private function texts(Worksheet $sheet, int $row, array $values): void
    {
        foreach ($values as $index => $value) {
            $sheet->setCellValueExplicit(chr(ord('A') + $index).$row, $value, DataType::TYPE_STRING);
        }
    }

    /**
     * @param  list<float>  $amounts
     */
    private function amounts(Worksheet $sheet, int $row, string $firstColumn, array $amounts): void
    {
        foreach ($amounts as $index => $amount) {
            $sheet->setCellValueExplicit(chr(ord($firstColumn) + $index).$row, $amount, DataType::TYPE_NUMERIC);
        }
        $sheet->getStyle($firstColumn.$row.':'.chr(ord($firstColumn) + count($amounts) - 1).$row)->getNumberFormat()->setFormatCode('#,##0.00');
    }

    private function autoSize(Worksheet $sheet, string $lastColumn): void
    {
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
