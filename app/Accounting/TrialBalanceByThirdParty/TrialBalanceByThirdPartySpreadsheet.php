<?php

declare(strict_types=1);

namespace App\Accounting\TrialBalanceByThirdParty;

use App\Accounting\TrialBalance\TrialBalanceReport;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * The trial balance by third party as the legacy Excel export
 * (cont-balancepruebaexcel.php) laid it out: the entity and its tax id, the
 * title with the period, the column headers, and one row per account or
 * third party in the order of the screen, without totals.
 *
 *     $sheet = (new TrialBalanceByThirdPartySpreadsheet($issuer, $report))->build();
 */
final readonly class TrialBalanceByThirdPartySpreadsheet
{
    public const string FILE_NAME = 'balanceprueba.xls';

    private const string ENTITY_FILL = 'CCCCCC';

    private const string TITLE_FILL = 'CCDDEE';

    private const string HEADER_FILL = '0066FF';

    public function __construct(private Issuer $issuer, private TrialBalanceReport $report)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setTitle('Balance de prueba por tercero');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('BALANCE DE PRUEBA');

        $titles = [
            1 => ["{$this->issuer->name} - {$this->issuer->taxId}", self::ENTITY_FILL],
            2 => ["BALANCE DE PRUEBA Periodo: {$this->report->dateFrom} - {$this->report->dateTo}", self::TITLE_FILL],
        ];
        foreach ($titles as $row => [$title, $fill]) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValueExplicit("A{$row}", $title, DataType::TYPE_STRING);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}:F{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB($fill);
        }

        $sheet->fromArray(['CUENTA', 'NOMBRE CUENTA', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'], null, 'A3');
        $sheet->getStyle('A3:F3')->getFill()->setFillType('solid')->getStartColor()->setRGB(self::HEADER_FILL);
        $sheet->getStyle('A1:F3')->getFont()->setBold(true);

        $row = 3;
        foreach ($this->report->lines as $line) {
            $row++;
            $sheet->setCellValueExplicit("A{$row}", $line->accountCode, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $line->accountName, DataType::TYPE_STRING);
            foreach (['C' => $line->openingBalance, 'D' => $line->debits, 'E' => $line->credits, 'F' => $line->closingBalance] as $column => $amount) {
                $sheet->setCellValueExplicit("{$column}{$row}", round($amount, 2), DataType::TYPE_NUMERIC);
            }
        }

        $sheet->getStyle("A1:F{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("C4:F{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
