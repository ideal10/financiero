<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Carga;

use Modules\Contabilidad\Exogena\Catalogo\CatalogoForm;
use Modules\Contabilidad\Exogena\InvalidExogena;
use Modules\Contabilidad\Exogena\Reporte\ExogenaCalculator;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel of the base load, written and read back: the sheets, titles and
 * columns of the legacy template, so the files staff already have still work.
 */
final class PlantillaCargaBase
{
    public const string FILE_NAME = 'parámetros-exogena.xlsx';

    private const int FIRST_ROW = 4;

    /** How many problems are shown at once. */
    private const int SHOWN_ERRORS = 5;

    /** Sheet => its title and headings. */
    private const array SHEETS = [
        'Formatos' => ['PLANTILLA FORMATOS PARA EXÓGENA', ['Formato', 'Nombre']],
        'Conceptos' => ['PLANTILLA PARA CARGA DE CONCEPTOS EXÓGENA', ['formato', 'codigo', 'Concepto']],
        'Columnas' => ['PLANTILLA PARA CARGA DE COLUMNAS EXÓGENA', ['Tipo', 'Nombre']],
    ];

    public static function write(CargaBase $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);
        $spreadsheet->getProperties()->setCreator('IDEAL 10')->setLastModifiedBy('IDEAL 10')->setTitle('Información base de exógena');
        $rows = [
            'Formatos' => array_map(static fn (array $row): array => [$row['format'], $row['name']], $data->formats),
            'Conceptos' => array_map(static fn (array $row): array => [$row['format'], $row['code'], $row['name']], $data->concepts),
            'Columnas' => array_map(static fn (array $row): array => [$row['calculated'] ? '2' : '1', $row['name']], $data->columns),
        ];
        foreach (self::SHEETS as $name => [$title, $headings]) {
            self::sheet($spreadsheet->createSheet()->setTitle($name), $title, $headings, $rows[$name]);
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Rows without any value are skipped.
     *
     * @throws InvalidExogena with the first problems, each with its sheet and row
     */
    public static function read(Spreadsheet $spreadsheet): CargaBase
    {
        if ($spreadsheet->getSheetCount() < count(self::SHEETS)) {
            throw new InvalidExogena('El archivo no tiene las tres hojas de la plantilla: Formatos, Conceptos y Columnas.');
        }

        $errors = [];
        $formats = [];
        foreach (self::rows($spreadsheet, 0, 2) as $row => [$format, $name]) {
            $errors[] = self::problem('Formatos', $row, [$format], $name, isset($formats[mb_strtolower($format)]));
            $formats[mb_strtolower($format)] = ['format' => $format, 'name' => $name];
        }
        $concepts = [];
        foreach (self::rows($spreadsheet, 1, 3) as $row => [$format, $code, $name]) {
            $key = mb_strtolower("{$format}|{$code}");
            $errors[] = self::problem('Conceptos', $row, [$format, $code], $name, isset($concepts[$key]))
                ?? (isset($formats[mb_strtolower($format)]) ? null : "Conceptos, fila {$row}: el formato {$format} no está en la hoja Formatos.");
            $concepts[$key] = ['format' => $format, 'code' => $code, 'name' => $name];
        }
        $columns = [];
        foreach (self::rows($spreadsheet, 2, 2) as $row => [$type, $name]) {
            $key = mb_strtolower($name);
            $errors[] = self::problem('Columnas', $row, [$type], $name, isset($columns[$key]))
                ?? (in_array($type, ['1', '2'], true) ? null : "Columnas, fila {$row}: el tipo debe ser 1 (fija) o 2 (calculada).");
            $columns[$key] = ['calculated' => $type === '2', 'name' => $name];
        }

        $errors = array_values(array_filter($errors));
        if ($errors !== []) {
            $more = count($errors) - self::SHOWN_ERRORS;
            throw new InvalidExogena(implode(' ', array_slice($errors, 0, self::SHOWN_ERRORS)).($more > 0 ? " Y {$more} más." : ''));
        }
        if ($formats === [] || $concepts === [] || $columns === []) {
            throw new InvalidExogena('Las hojas Formatos, Conceptos y Columnas deben tener datos desde la fila '.self::FIRST_ROW.'.');
        }
        $fixed = count(array_filter($columns, static fn (array $column): bool => ! $column['calculated']));
        if ($fixed !== ExogenaCalculator::FIXED_COLUMNS) {
            throw new InvalidExogena('La hoja Columnas debe tener '.ExogenaCalculator::FIXED_COLUMNS." columnas fijas (tipo 1), en el orden de la plantilla; tiene {$fixed}.");
        }

        return new CargaBase(array_values($formats), array_values($concepts), array_values($columns));
    }

    /**
     * @param  list<string>  $codes
     */
    private static function problem(string $sheet, int $row, array $codes, string $name, bool $isRepeated): ?string
    {
        return match (true) {
            in_array('', $codes, true) || $name === '' => "{$sheet}, fila {$row}: faltan datos.",
            max(array_map(mb_strlen(...), $codes)) > CatalogoForm::CODE_LENGTH => "{$sheet}, fila {$row}: el código admite hasta ".CatalogoForm::CODE_LENGTH.' caracteres.',
            mb_strlen($name) > CatalogoForm::NAME_LENGTH => "{$sheet}, fila {$row}: el nombre admite hasta ".CatalogoForm::NAME_LENGTH.' caracteres.',
            $isRepeated => "{$sheet}, fila {$row}: está repetida.",
            default => null,
        };
    }

    /**
     * The sheet's rows with data, by their number.
     *
     * @return array<int, list<string>>
     */
    private static function rows(Spreadsheet $spreadsheet, int $sheet, int $columns): array
    {
        $worksheet = $spreadsheet->getSheet($sheet);
        $rows = [];
        for ($row = self::FIRST_ROW, $last = $worksheet->getHighestDataRow(); $row <= $last; $row++) {
            $cells = array_map(static fn (int $column): string => trim((string) $worksheet->getCell([$column, $row])->getValue()), range(1, $columns));
            if (implode('', $cells) !== '') {
                $rows[$row] = $cells;
            }
        }

        return $rows;
    }

    /**
     * Codes are written as text, so 01 does not come back as 1.
     *
     * @param  list<string>  $headings
     * @param  list<list<string>>  $rows
     */
    private static function sheet(Worksheet $sheet, string $title, array $headings, array $rows): void
    {
        $last = chr(ord('A') + count($headings) - 1);
        $sheet->setCellValue('A1', 'CONTABILIDAD')->setCellValue('A2', $title)->mergeCells("A1:{$last}1")->mergeCells("A2:{$last}2");
        $sheet->fromArray($headings, null, 'A3');
        foreach ($rows as $index => $row) {
            foreach ($row as $column => $value) {
                $sheet->setCellValueExplicit([$column + 1, self::FIRST_ROW + $index], $value, DataType::TYPE_STRING);
            }
        }
        foreach (range('A', $last) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->getStyle("A1:{$last}3")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]],
        ]);
        $sheet->getStyle('A1:A2')->getFont()->setName('Verdana')->setSize(10);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C8C8C8');
        $sheet->getStyle("A3:{$last}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('99DDFF');
    }
}
