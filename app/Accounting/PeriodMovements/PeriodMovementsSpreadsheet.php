<?php

declare(strict_types=1);

namespace App\Accounting\PeriodMovements;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * The Movimientos por Periodo report as the legacy "Exportar Excel"
 * (cont-auxiliarmovimientosexcel.php) laid it out: two title rows and one row
 * per voucher line, with no totals and no voucher rows. As there, the
 * headings do not match the columns from the fourth on: CC holds the
 * account, CUENTA the account name and NOMBRE CUENTA the cost center.
 */
final readonly class PeriodMovementsSpreadsheet
{
    public const string FILE_NAME = 'contabilidadmovimientos.xls';

    private const array HEADINGS = ['FECHA', 'TIPO COMPROBANTE', 'NO COMPROBANTE', 'CC', 'CUENTA', 'NOMBRE CUENTA', 'TERCERO', 'NOMBRE TERCERO', 'DETALLE', 'DEBITOS', 'CREDITOS'];

    /**
     * @param  string  $period  as the legacy screen sent it ("01/03/2026 - 31/03/2026")
     */
    public function __construct(private Issuer $issuer, private PeriodMovementsResult $movements, private string $period)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Movimientos por periodo');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('MOVIMIENTOS');

        foreach (["{$this->issuer->name} - {$this->issuer->taxId}", "MOVIMIENTOS CONTABLES - Periodo: {$this->period}"] as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:K{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB($row === 1 ? 'CCCCCC' : 'CCDDEE');
        }
        $sheet->fromArray(self::HEADINGS, null, 'A3');
        $sheet->getStyle('A3:K3')->getFill()->setFillType('solid')->getStartColor()->setRGB('0066FF');
        $sheet->getStyle('A3:K3')->getFont()->setBold(true);

        $row = 3;
        foreach ($this->movements->entries as $entry) {
            $row++;
            $texts = [$entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->account, $entry->accountName, $entry->costCenter, $entry->thirdParty, $entry->thirdPartyName, $entry->detail];
            foreach ($texts as $index => $text) {
                $sheet->setCellValueExplicit(chr(ord('A') + $index).$row, $text, DataType::TYPE_STRING);
            }
            $sheet->setCellValueExplicit("J{$row}", $entry->debit, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("K{$row}", $entry->credit, DataType::TYPE_NUMERIC);
        }
        if ($row > 3) {
            $sheet->getStyle("J4:K{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->getStyle("A3:K{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
