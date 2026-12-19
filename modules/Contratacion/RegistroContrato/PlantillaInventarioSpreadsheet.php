<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * The template to load a contract's warehouse articles from Excel, as
 * registro_formato_cargue_inventario.php built it: a sheet to fill in
 * (rows 5 to 50: code from a list, name and unit looked up, quantity, unit
 * value and their product) and a sheet with every active article.
 * PlantillaInventarioReader reads it back.
 */
final readonly class PlantillaInventarioSpreadsheet
{
    /** The first row the user fills in; row 4 holds the headings. */
    public const int FIRST_ROW = 5;

    /** The last row with the lookups and the list of codes. */
    public const int LAST_ROW = 50;

    /**
     * @param  list<array{code: string, name: string, unit: string}>  $articles
     */
    public function __construct(private array $articles)
    {
    }

    public static function fileName(string $timestamp): string
    {
        return 'plantilla_cargue_inventario_'.$timestamp.'.xlsx';
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('IDEAL 10')
            ->setTitle('Plantilla cargue inventario - Registro contrato')
            ->setSubject('Formato cargue inventario')
            ->setDescription('Plantilla para cargue de códigos de inventario');

        $header = [
            'font' => ['bold' => true, 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '99DDFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $cell = [
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];

        $load = $spreadsheet->getActiveSheet();
        $load->setTitle('Cargue inventario');
        $load->mergeCells('A1:F1');
        $load->setCellValue('A1', 'PLANTILLA CARGUE DE CÓDIGOS DE INVENTARIO');
        $load->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $load->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $load->getRowDimension(1)->setRowHeight(25);
        $load->setCellValue('A2', 'Ingrese los códigos de inventario en las filas siguientes. Consulte la pestaña "Inventario existente" para ver los códigos ya creados en el sistema.');
        $load->mergeCells('A2:F2');
        $load->getStyle('A2')->getFont()->setSize(9)->setItalic(true);
        $load->getStyle('A2')->getAlignment()->setWrapText(true);
        $load->getRowDimension(2)->setRowHeight(30);
        foreach (['Código de inventario', 'Nombre', 'Unidad de medida', 'Cantidad', 'Valor unitario', 'Subtotal'] as $index => $title) {
            $column = chr(ord('A') + $index);
            $load->setCellValue($column.'4', $title);
            $load->getStyle($column.'4')->applyFromArray($header);
        }
        $load->getRowDimension(4)->setRowHeight(20);
        $load->getStyle('A'.self::FIRST_ROW.':F'.self::LAST_ROW)->applyFromArray($cell);
        foreach (['A' => 22, 'B' => 40, 'C' => 18, 'D' => 12, 'E' => 15, 'F' => 15] as $column => $width) {
            $load->getColumnDimension($column)->setWidth($width);
        }

        $list = $spreadsheet->createSheet();
        $list->setTitle('Inventario existente');
        $list->mergeCells('A1:C1');
        $list->setCellValue('A1', 'CÓDIGOS DE INVENTARIO CREADOS EN EL SISTEMA');
        $list->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $list->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $list->getRowDimension(1)->setRowHeight(25);
        $list->setCellValue('A2', 'Listado de códigos de inventario existentes. Use estos códigos en la pestaña "Cargue inventario" para el registro de contratos.');
        $list->mergeCells('A2:C2');
        $list->getStyle('A2')->getFont()->setSize(9)->setItalic(true);
        $list->getStyle('A2')->getAlignment()->setWrapText(true);
        $list->getRowDimension(2)->setRowHeight(30);
        foreach (['Código de inventario', 'Nombre', 'Unidad de medida'] as $index => $title) {
            $column = chr(ord('A') + $index);
            $list->setCellValue($column.'4', $title);
            $list->getStyle($column.'4')->applyFromArray($header);
        }
        $list->getRowDimension(4)->setRowHeight(20);
        $row = self::FIRST_ROW;
        foreach ($this->articles as $article) {
            $list->setCellValueExplicit('A'.$row, $article['code'], DataType::TYPE_STRING);
            $list->setCellValue('B'.$row, $article['name']);
            $list->setCellValueExplicit('C'.$row, $article['unit'], DataType::TYPE_STRING);
            $list->getStyle("A{$row}:C{$row}")->applyFromArray($cell);
            $row++;
        }
        foreach (['A' => 22, 'B' => 50, 'C' => 18] as $column => $width) {
            $list->getColumnDimension($column)->setWidth($width);
        }

        $lastArticle = $row - 1;
        if ($lastArticle >= self::FIRST_ROW) {
            $spreadsheet->addNamedRange(new NamedRange('codigos_inventario', $list, '$A$'.self::FIRST_ROW.':$A$'.$lastArticle));
            $lookup = "'Inventario existente'!\$A\$".self::FIRST_ROW.':$C$'.$lastArticle;
            for ($r = self::FIRST_ROW; $r <= self::LAST_ROW; $r++) {
                $validation = $load->getCell('A'.$r)->getDataValidation();
                $validation->setType(DataValidation::TYPE_LIST);
                $validation->setErrorStyle(DataValidation::STYLE_STOP);
                $validation->setAllowBlank(true);
                $validation->setShowInputMessage(true);
                $validation->setShowErrorMessage(true);
                $validation->setShowDropDown(true);
                $validation->setFormula1('=codigos_inventario');
                $load->setCellValue('B'.$r, "=IFERROR(VLOOKUP(\$A{$r},{$lookup},2,FALSE),\"\")");
                $load->setCellValue('C'.$r, "=IFERROR(VLOOKUP(\$A{$r},{$lookup},3,FALSE),\"\")");
                $load->setCellValue('F'.$r, "=IF(AND(D{$r}<>\"\",E{$r}<>\"\"),D{$r}*E{$r},\"\")");
            }
        }

        $range = static fn (string $column): string => $column.self::FIRST_ROW.':'.$column.self::LAST_ROW;
        $load->getStyle($range('D'))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
        $load->getStyle($range('E'))->getNumberFormat()->setFormatCode('#,##0.00');
        $load->getStyle($range('F'))->getNumberFormat()->setFormatCode('#,##0.00');
        $load->getStyle('D'.self::FIRST_ROW.':F'.self::LAST_ROW)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
