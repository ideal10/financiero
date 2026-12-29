<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\VariacionesTrimestrales;

use App\LegacyNumber;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

/**
 * The Excel of the variations (cont-var_trimestra_excel.php), with the figures
 * of the screen: current less previous, over the previous balance. The legacy
 * file, an .xls, worked its last two columns the other way round.
 */
final readonly class VariacionesSpreadsheet
{
    public const string FILE_NAME = 'REPORTE VARIACIONES TRIMESTRALES.xlsx';

    public function __construct(private VariacionesResult $result)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('VARIACIONES');
        $sheet->mergeCells('A1:F1')->setCellValue('A1', 'Variacion trimestral');
        $title = $sheet->getStyle('A1');
        $title->getFont()->setName('Courier New')->setSize(15)->setBold(true)->setUnderline(Font::UNDERLINE_SINGLE);
        $title->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        foreach (['A1', 'A2:F2'] as $range) {
            $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('A6E5F3');
        }
        $sheet->getStyle('A2:F2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->fromArray(['CODIGO', 'CUENTA', 'Saldo Final - Vigencia Anterior', 'Saldo Final - Vigencia Actual', 'Variacion Relativa', 'Variacion Porcentual'], null, 'A2');

        foreach ($this->result->lines as $index => $line) {
            $row = $index + 3;
            $previous = round($line->previous, 2);
            $current = round($line->current, 2);
            $percentage = round(LegacyNumber::divide($current - $previous, $previous) * 100, 2);
            $sheet->setCellValueExplicit("A{$row}", $line->account, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $line->name, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $previous, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("D{$row}", $current, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("E{$row}", $current - $previous, DataType::TYPE_NUMERIC);
            if (is_finite($percentage)) {
                $sheet->setCellValueExplicit("F{$row}", $percentage, DataType::TYPE_NUMERIC);
            }
            if (strlen($line->account) < 6) {
                $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
            }
        }

        $sheet->getColumnDimension('B')->setWidth(40);
        foreach (['A', 'C', 'D', 'E', 'F'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
