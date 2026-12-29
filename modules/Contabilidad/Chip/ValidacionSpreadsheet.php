<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * The Excel Validar saldos and Razonabilidad shared (xlsvalidarchip.php): each
 * account's balance next to the CHIP one, in whole pesos, the 6-digit ones
 * that differ in yellow. The legacy file was an HTML table named .xls; this is
 * a workbook.
 */
final readonly class ValidacionSpreadsheet
{
    public const string FILE_NAME = 'validarchip.xlsx';

    /**
     * @param  list<array{account: string, name: string, opening: float, chip: float}>  $rows
     */
    public function __construct(private RangoChip $range, private array $rows)
    {
    }

    public function build(): Spreadsheet
    {
        $quarter = $this->range->period->id;
        /* The heading of the CHIP column, as xlsvalidarchip.php worked it out: not the screen's rule. */
        [$chipQuarter, $chipYear] = $quarter < 4 ? [$quarter - 1, $this->range->year] : [4, $this->range->year - 1];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->mergeCells('A1:D1')->setCellValue('A1', 'VALIDAR SALDOS CHIP');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->fromArray(['Trimestre', RangoChip::quarterName($quarter), 'Vigencia', (string) $this->range->year], null, 'A2');
        $sheet->fromArray([
            'Cuenta',
            'Nombre',
            'Saldo Inicial Balance '.RangoChip::quarterName($quarter).' '.$this->range->year,
            'Saldo Final CHIP '.RangoChip::quarterName($chipQuarter).' '.$chipYear,
        ], null, 'A3');
        $sheet->getStyle('A3:D3')->getFont()->setBold(true);

        foreach ($this->rows as $index => $row) {
            $line = $index + 4;
            $sheet->setCellValueExplicit("A{$line}", $row['account'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$line}", $row['name'], DataType::TYPE_STRING);
            $sheet->setCellValue("C{$line}", round($row['opening']));
            $sheet->setCellValue("D{$line}", round($row['chip']));
            if (strlen($row['account']) === 6 && number_format($row['opening']) !== number_format($row['chip'])) {
                $sheet->getStyle("A{$line}:D{$line}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF99');
            }
        }
        $sheet->getStyle('C4:D'.(count($this->rows) + 3))->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getColumnDimension('A')->setWidth(14);
        $sheet->getColumnDimension('B')->setWidth(60);
        $sheet->getColumnDimension('C')->setWidth(32);
        $sheet->getColumnDimension('D')->setWidth(32);

        return $spreadsheet;
    }
}
