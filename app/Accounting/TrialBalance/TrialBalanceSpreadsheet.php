<?php

declare(strict_types=1);

namespace App\Accounting\TrialBalance;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * The trial balance as the legacy Excel export (cont-balancepruebanicspexcel.php)
 * laid it out: the entity, its tax id, the title and the period on top, then
 * one row per account, the accounts shorter than 9 digits in bold.
 *
 *     $sheet = (new TrialBalanceSpreadsheet($issuer, $report))->build();
 */
final readonly class TrialBalanceSpreadsheet
{
    public const string FILE_NAME = 'Teso-balanceprueba.xls';

    private const string TITLE_FILL = '61CBF3';

    private const string HEADER_FILL = '4D93D9';

    /** Accounts shorter than this show in bold. */
    private const int DETAIL_DIGITS = 9;

    public function __construct(private Issuer $issuer, private TrialBalanceReport $report)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Balance de prueba');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BALANCE DE PRUEBA');

        foreach ([$this->issuer->name, $this->issuer->taxId, 'Balance de prueba', "{$this->report->dateFrom} - {$this->report->dateTo}"] as $index => $title) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", $title);
            $sheet->getStyle("A{$row}")->getFont()->setName('Arial')->setSize($row === 1 ? 16 : 12)->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        }
        $sheet->getStyle('A1:F4')->getFill()->setFillType('solid')->getStartColor()->setRGB(self::TITLE_FILL);

        $sheet->fromArray(['CUENTA', 'NOMBRE CUENTA', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'], null, 'A5');
        $sheet->getStyle('A5:F5')->getFill()->setFillType('solid')->getStartColor()->setRGB(self::HEADER_FILL);
        $sheet->getStyle('A5:F5')->applyFromArray([
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THICK],
                'bottom' => ['borderStyle' => Border::BORDER_THICK],
                'left' => ['borderStyle' => Border::BORDER_THIN],
                'right' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
        ]);

        $row = 5;
        foreach ($this->report->lines as $line) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", (float) $line->accountCode, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$row}", $line->accountName, DataType::TYPE_STRING);
            foreach (['C' => $line->openingBalance, 'D' => $line->debits, 'E' => $line->credits, 'F' => $line->closingBalance] as $column => $amount) {
                $sheet->setCellValueExplicit("{$column}{$row}", round($amount, 2), DataType::TYPE_NUMERIC);
            }
            $sheet->getStyle("A{$row}:F{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            if (strlen($line->accountCode) < self::DETAIL_DIGITS) {
                $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
            }
        }

        $sheet->getStyle("A5:F{$row}")->getFont()->setName('Arial')->setSize(9);
        $sheet->getStyle("C5:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("C6:F{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("A1:F{$row}")->applyFromArray(['borders' => [
            'left' => ['borderStyle' => Border::BORDER_THICK],
            'right' => ['borderStyle' => Border::BORDER_THICK],
        ]]);
        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
