<?php

declare(strict_types=1);

namespace App\Accounting\ThirdPartyBalance;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * The Auxiliar por Cuenta / Tercero report as the legacy "Exportar Excel"
 * (cont-auxiliarcuentaterceroexcel.php) laid it out: the entity and the
 * period, then one row per line with no totals. The amounts go rounded to
 * cents, as the legacy screen handed them over.
 */
final readonly class ThirdPartyBalanceSpreadsheet
{
    public const string FILE_NAME = 'contabilidadcuentatercero.xls';

    private const array HEADINGS = ['CUENTA', 'CONCEPTO', 'TERCERO', 'NOMBRE TERCERO', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO'];

    /**
     * @param  string  $period  as the screen shows it ("2026-01-01 - 2026-03-31")
     */
    public function __construct(private Issuer $issuer, private ThirdPartyBalanceResult $report, private string $period)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Auxiliar por cuenta y tercero');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('AUXILIAR CUENTA TERCERO');

        $titles = ["{$this->issuer->name} - {$this->issuer->taxId}", "AUXILIAR CONTABILIDAD CUENTA TERCERO - Periodo: {$this->period}"];
        foreach ($titles as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:H{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB($row === 1 ? 'CCCCCC' : 'CCDDEE');
        }
        $sheet->fromArray(self::HEADINGS, null, 'A3');
        $sheet->getStyle('A3:H3')->getFont()->setBold(true);
        $sheet->getStyle('A3:H3')->getFill()->setFillType('solid')->getStartColor()->setRGB('0066FF');

        $row = 3;
        foreach ($this->report->lines as $line) {
            $row++;
            foreach ([$line->account, $line->accountName, $line->thirdParty, $line->thirdPartyName] as $index => $text) {
                $sheet->setCellValueExplicit(chr(ord('A') + $index).$row, $text, DataType::TYPE_STRING);
            }
            foreach ([$line->openingBalance, $line->debits, $line->credits, $line->closingBalance] as $index => $amount) {
                $sheet->setCellValueExplicit(chr(ord('E') + $index).$row, ThirdPartyBalanceResult::exportedLineAmount($amount), DataType::TYPE_NUMERIC);
            }
        }
        $sheet->getStyle("E4:H{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("A1:H{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
