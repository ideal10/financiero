<?php

declare(strict_types=1);

namespace App\Accounting\BankReconciliation;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * The Excel of the Informe Conciliación screen, as the legacy
 * cont-conciliacionexcel.php wrote it from the screen's rows: a numbered row
 * per account with the amounts as the screen printed them ("$1.234,56", as
 * text) and the status.
 */
final readonly class BankReconciliationSpreadsheet
{
    public const string FILE_NAME = 'conciliacion bancaria.xlsx';

    private const string HEADER_FILL = 'A6E5F3';

    /**
     * @param  list<BankReconciliationLine>  $lines
     */
    public function __construct(private array $lines)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle('Conciliacion Bancaria')
            ->setSubject('Contabilidad')
            ->setCategory('Conciliacion');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Detallado');

        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'CONCILIACION BANCARIA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->fromArray(['No', 'CUENTA CONTABLE', 'BANCO', 'SALDO EXTRACTO', 'SALDO EXTRACTO CALC', 'DIFERENCIA', 'SALDO LIBROS', 'ESTADO'], null, 'A2');
        $sheet->getStyle('A1:H2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER_FILL);

        $row = 3;
        foreach ($this->lines as $index => $line) {
            $sheet->setCellValueExplicit("A{$row}", $index + 1, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$row}", $line->account, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $line->bankName, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", BankReconciliationLine::money($line->statementBalance), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", BankReconciliationLine::money($line->calculatedBalance), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", BankReconciliationLine::money($line->difference), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", BankReconciliationLine::money($line->bookBalance), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$row}", $line->status->label(), DataType::TYPE_STRING);
            $row++;
        }

        $sheet->getStyle('A2:H'.($row - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
