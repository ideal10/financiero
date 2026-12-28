<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * The report as the legacy screen exported it: two title rows, the names of
 * the columns in the third and the data from the fourth, so what staff paste
 * into the DIAN's validator does not move. Codes with a leading zero stay text.
 */
final readonly class ExogenaSpreadsheet
{
    private const int HEADING_ROW = 3;

    public function __construct(private ExogenaReport $report)
    {
    }

    public function fileName(): string
    {
        return 'exogena_formato_'.preg_replace('/[^\w().-]+/u', '_', $this->report->format).'_'.$this->report->year.'.xlsx';
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setLastModifiedBy('IDEAL 10')->setTitle("Exógena formato {$this->report->format}");
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Exogena');
        $last = Coordinate::stringFromColumnIndex(max(1, count($this->report->columns)));

        $sheet->setCellValue('A1', 'CONTABILIDAD')->setCellValue('A2', "EXÓGENA FORMATO {$this->report->format} AÑO {$this->report->year}");
        if ($last !== 'A') {
            $sheet->mergeCells("A1:{$last}1")->mergeCells("A2:{$last}2");
        }
        $sheet->fromArray([array_column($this->report->columns, 'name'), ...$this->report->rows], null, 'A'.self::HEADING_ROW, true);
        foreach (array_keys($this->report->columns) as $index) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setAutoSize(true);
        }

        $sheet->getStyle("A1:{$last}".self::HEADING_ROW)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]],
        ]);
        $sheet->getStyle('A1:A2')->getFont()->setName('Verdana')->setSize(10);
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C8C8C8');
        $heading = $sheet->getStyle('A'.self::HEADING_ROW.":{$last}".self::HEADING_ROW);
        $heading->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('008080');
        $heading->getFont()->getColor()->setRGB('FFFFFF');

        return $spreadsheet;
    }
}
