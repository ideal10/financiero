<?php

declare(strict_types=1);

namespace App\Spreadsheet;

use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Writes the entity's name in the first row of a sheet, over the columns it is
 * merged across: on one line when it fits their width, and otherwise on two,
 * in a taller row, instead of cutting it.
 */
final class IssuerRow
{
    /** Column width a bold capital of the 14-point name takes. */
    private const float LETTER_WIDTH = 1.7;

    private const float LINE_HEIGHT = 19.0;

    /**
     * To be called once the columns have their width and the row its style.
     */
    public static function write(Worksheet $sheet, Issuer $issuer, string $from, string $to): void
    {
        $width = 0.0;
        for ($column = Coordinate::columnIndexFromString($from); $column <= Coordinate::columnIndexFromString($to); $column++) {
            $width += $sheet->getColumnDimensionByColumn($column)->getWidth();
        }
        $rows = static fn (string $line): int => (int) ceil(mb_strlen($line) * self::LETTER_WIDTH / max(1.0, $width));
        if ($rows($issuer->name) <= 1) {
            return;
        }

        $lines = $issuer->nameInTwoLines();
        $sheet->setCellValueExplicit("{$from}1", implode("\n", $lines), DataType::TYPE_STRING);
        $sheet->getStyle("{$from}1")->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(self::LINE_HEIGHT * array_sum(array_map($rows, $lines)));
    }
}
