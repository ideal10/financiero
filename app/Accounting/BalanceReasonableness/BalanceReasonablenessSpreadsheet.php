<?php

declare(strict_types=1);

namespace App\Accounting\BalanceReasonableness;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/**
 * The Excel of the Razonabilidad Saldos Finales screen, as the legacy
 * xlsvalidarchip.php wrote it from the screen's rows: each account's name,
 * opening balance (not the closing balance the screen shows) and CHIP closing
 * balance in whole pesos, with the six digit accounts whose two amounts
 * differ in yellow. The legacy screen never posted the quarter and fiscal
 * year that sheet asks for, so they stay blank, as they did.
 */
final readonly class BalanceReasonablenessSpreadsheet
{
    public const string FILE_NAME = 'validarchip.xls';

    /** The accounts compared against CHIP. */
    private const int CHIP_DIGITS = 6;

    private const string DIFFERENCE_FILL = 'FFFF99';

    public function __construct(private BalanceReasonablenessResult $result)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Validar saldos CHIP');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('VALIDAR SALDOS CHIP');

        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'VALIDAR SALDOS CHIP');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A1:D2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->fromArray(['Trimestre', '', 'Vigencia', ''], null, 'A2');
        $sheet->fromArray(['Cuenta', 'Nombre', 'Saldo Inicial Balance', 'Saldo Final CHIP'], null, 'A3');

        $row = 4;
        foreach ($this->result->lines as $line) {
            $chip = (float) ($line->chipBalance ?? 0);
            $sheet->setCellValueExplicit("A{$row}", $line->account, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $line->name, DataType::TYPE_STRING);
            $sheet->setCellValue("C{$row}", round($line->openingBalance));
            $sheet->setCellValue("D{$row}", round($chip));
            if (strlen($line->account) === self::CHIP_DIGITS && number_format($line->openingBalance) !== number_format($chip)) {
                $sheet->getStyle("A{$row}:D{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB(self::DIFFERENCE_FILL);
            }
            $row++;
        }
        if ($row > 4) {
            $sheet->getStyle('C4:D'.($row - 1))->getNumberFormat()->setFormatCode('#,##0');
        }
        foreach (['A' => 14, 'B' => 60, 'C' => 24, 'D' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        return $spreadsheet;
    }
}
