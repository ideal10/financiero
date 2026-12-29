<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Writes the rows of a format into its sheet of "FORMATOS ALCALDIA.xlsx", from
 * the third row down, every value as text.
 */
final class PlantillaAlcaldia
{
    public const string FILE = 'formatos/FORMATOS ALCALDIA.xlsx'; // @storage-path: read through Storage::assets()

    private const int FIRST_ROW = 3;

    /**
     * @param  list<list<string>>  $rows  one cell per column, from A
     */
    public static function fill(Spreadsheet $template, int $sheet, array $rows): Spreadsheet
    {
        foreach ($rows as $index => $row) {
            $line = self::FIRST_ROW + $index;
            $range = 'A'.$line.':'.chr(ord('A') + count($row) - 1).$line;
            // As legacy: the first row is styled on the sheet the template
            // opens on, the following ones on the sheet being written.
            $styled = $template->getActiveSheet();
            $styled->getStyle($range)->getFont()->setBold(false)->setName('Arial')->setSize(10)->getColor()->setRGB('000000');
            $styled->getStyle($range)->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]]]);
            $template->setActiveSheetIndex($sheet);
            foreach ($row as $column => $value) {
                $template->getActiveSheet()->setCellValueExplicit(chr(ord('A') + $column).$line, $value, DataType::TYPE_STRING);
            }
        }
        $template->setActiveSheetIndex($sheet);

        return $template;
    }
}
