<?php

declare(strict_types=1);

namespace App\Accounting\ThirdPartyLedger;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * The Auxiliar por Tercero x Cuenta report as the legacy "Exportar Excel"
 * (cont-auxiliartercerocuentaexcel_new.php) laid it out: a title block, one
 * row per voucher line and the totals. The running balances and totals go
 * with the 14 significant digits the legacy screen handed over
 * (ThirdPartyLedgerResult::exported()).
 */
final readonly class ThirdPartyLedgerSpreadsheet
{
    public const string FILE_NAME = 'Cont-auxiliar_tercero_cuenta.xls';

    private const array HEADINGS = ['FECHA', 'TIPO COMP', 'NO COMP', 'CC', 'CUENTA', 'CONCEPTO', 'TERCERO', 'NOMBRE TERCERO', 'SALDO ANT.', 'DEBITO', 'CREDITO', 'NUEVO SALDO'];

    /**
     * @param  string  $period  as the screen shows it ("2026-01-01 - 2026-03-31")
     */
    public function __construct(private Issuer $issuer, private ThirdPartyLedgerResult $ledger, private string $period)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Auxiliar por tercero y cuenta');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('AUXILIAR TERCERO CUENTA');

        foreach ([$this->issuer->name, $this->issuer->taxId, 'Movimientos contables', $this->period] as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:L{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setName('Arial')->setSize($row === 1 ? 16 : 12)->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        }
        $sheet->getStyle('A1:F4')->getFill()->setFillType('solid')->getStartColor()->setRGB('61CBF3');
        $sheet->fromArray(self::HEADINGS, null, 'A5');
        $sheet->getStyle('A5:L5')->getFill()->setFillType('solid')->getStartColor()->setRGB('4D93D9');
        $sheet->getStyle('A5:L5')->applyFromArray([
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THICK],
                'bottom' => ['borderStyle' => Border::BORDER_THICK],
                'left' => ['borderStyle' => Border::BORDER_THIN],
                'right' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
        ]);

        $row = 5;
        foreach ($this->ledger->entries as $entry) {
            $row++;
            $texts = [$entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->costCenter, "{$entry->account} - {$entry->accountName}", $entry->detail, $entry->thirdParty, $entry->thirdPartyName];
            foreach ($texts as $index => $text) {
                $sheet->setCellValueExplicit(chr(ord('A') + $index).$row, $text, DataType::TYPE_STRING);
            }
            $amounts = [ThirdPartyLedgerResult::exported($entry->balanceBefore), $entry->debit, $entry->credit, ThirdPartyLedgerResult::exported($entry->balanceAfter)];
            foreach ($amounts as $index => $amount) {
                $sheet->setCellValueExplicit(chr(ord('I') + $index).$row, $amount, DataType::TYPE_NUMERIC);
            }
            $sheet->getStyle("A{$row}:L{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        $row++;
        $sheet->setCellValueExplicit("H{$row}", 'Totales:', DataType::TYPE_STRING);
        foreach (array_values($this->ledger->exportedTotals()) as $index => $amount) {
            $sheet->setCellValueExplicit(chr(ord('I') + $index).$row, $amount, DataType::TYPE_NUMERIC);
        }
        $sheet->getStyle("F{$row}:L{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getStyle("I6:L{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("A5:L{$row}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("G6:L{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A1:L{$row}")->applyFromArray(['borders' => [
            'left' => ['borderStyle' => Border::BORDER_THICK],
            'right' => ['borderStyle' => Border::BORDER_THICK],
        ]]);
        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
