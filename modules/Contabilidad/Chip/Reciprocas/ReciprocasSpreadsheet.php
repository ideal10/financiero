<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\Reciprocas;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * The Excel of the reciprocal operations, as the legacy screens wrote it.
 */
final readonly class ReciprocasSpreadsheet
{
    public const string FILE_NAME = 'CGN2015_002_OPERACIONES_RECIPROCAS_CONVERGENCIA.xlsx';

    /**
     * @param  array{data: list<array{comprobante: string, nombre: string, tercero: string, saldo: int|float, saldo_chip: int|float, tipo: int}>, total: int}  $report
     */
    public function __construct(private array $report)
    {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getStyle('A:J')->applyFromArray(['alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER]]);
        $sheet->mergeCells('A1:F1')->mergeCells('A2:F2');
        $sheet->setCellValue('A1', 'CONTABILIDAD')->setCellValue('A2', 'OPERACIONES RECÍPROCAS');
        $sheet->getStyle('A1:A2')->applyFromArray(['font' => ['bold' => true, 'name' => 'Verdana', 'size' => 10], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C8C8C8');
        $sheet->fromArray(['Código', 'Cuenta', 'Código entidad', 'Saldo final', 'Corriente', 'No corriente'], null, 'A3');
        $sheet->getStyle('A3:F3')->applyFromArray(['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '99DDFF']]]);
        $border = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]];
        $sheet->getStyle('A1:F3')->applyFromArray($border);
        $parent = ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3399CC']]];

        $row = 4;
        foreach ($this->report['data'] as $data) {
            foreach (['A' => $data['comprobante'], 'B' => $data['nombre'], 'C' => $data['tercero']] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }
            foreach (['D' => $data['saldo'], 'E' => $data['tipo'] === 0 ? $data['saldo_chip'] : 0, 'F' => $data['tipo'] === 1 ? $data['saldo_chip'] : 0] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, (float) $value, DataType::TYPE_NUMERIC);
            }
            $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($border + (strlen($data['comprobante']) < 6 ? $parent : []));
            $row++;
        }
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("C{$row}", 'TOTAL ')->setCellValueExplicit("D{$row}", (float) $this->report['total'], DataType::TYPE_NUMERIC);
        $sheet->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('3399CC');
        $sheet->getStyle("C{$row}:D{$row}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($border);
        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
