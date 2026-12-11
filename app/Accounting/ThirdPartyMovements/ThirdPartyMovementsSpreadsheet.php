<?php

declare(strict_types=1);

namespace App\Accounting\ThirdPartyMovements;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * The Auxiliar por Tercero report as the legacy "Exportar Excel"
 * (cont-auxiliarterceroexcel.php) laid it out: two title rows and one row per
 * voucher line, with no totals. As there, the TERCERO column holds the third
 * party's name and NOMBRE TERCERO is blank. The running balances go with the
 * 14 significant digits the legacy screen handed over
 * (ThirdPartyMovementsResult::exported()).
 */
final readonly class ThirdPartyMovementsSpreadsheet
{
    public const string FILE_NAME = 'auxiliartercero.xls';

    private const array HEADINGS = ['FECHA', 'TIPO COMPROBANTE', 'NO COMPROBANTE', 'CC', 'CUENTA', 'NOMBRE CUENTA', 'TERCERO', 'NOMBRE TERCERO', 'DETALLE', 'SALDO ANTERIOR', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'];

    /**
     * @param  string  $period  as the screen shows it ("2026-01-01 - 2026-03-31")
     */
    public function __construct(private Issuer $issuer, private ThirdPartyMovementsResult $movements, private string $period)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Auxiliar por tercero');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('AUXILIAR TERCERO');

        foreach (["{$this->issuer->name} - {$this->issuer->taxId}", "MOVIMIENTOS CONTABLES - Periodo: {$this->period}"] as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:M{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB($row === 1 ? 'CCCCCC' : 'CCDDEE');
        }
        $sheet->fromArray(self::HEADINGS, null, 'A3');
        $sheet->getStyle('A3:M3')->getFill()->setFillType('solid')->getStartColor()->setRGB('0066FF');
        $sheet->getStyle('A3:M3')->getFont()->setBold(true);

        $row = 3;
        foreach ($this->movements->entries as $entry) {
            $row++;
            $texts = [$entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->costCenter, $entry->account, $entry->accountName, $entry->thirdPartyName, '', $entry->detail];
            foreach ($texts as $index => $text) {
                $sheet->setCellValueExplicit(chr(ord('A') + $index).$row, $text, DataType::TYPE_STRING);
            }
            $amounts = [ThirdPartyMovementsResult::exported($entry->balanceBefore), $entry->debit, $entry->credit, ThirdPartyMovementsResult::exported($entry->balanceAfter)];
            foreach ($amounts as $index => $amount) {
                $sheet->setCellValueExplicit(chr(ord('J') + $index).$row, $amount, DataType::TYPE_NUMERIC);
            }
        }
        if ($row > 3) {
            $sheet->getStyle("J4:M{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->getStyle("A3:M{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', 'M') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
