<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalculationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Reads the planned acquisitions of a procurement plan file: the official
 * format of Colombia Compra Eficiente (section B, below the entity's data)
 * or the system's own template (PlantillaPaaSpreadsheet). Both have the same
 * eleven columns in the same order, so the table is found by its headings,
 * wherever it starts.
 *
 * It rejects nothing in a line: what it does not recognize is left empty
 * with the text the sheet had, and CarguePaaValidator says what is missing.
 *
 * Unlike carguePaa_controller.php, "345 dias" are days and not months, an
 * unknown month is not taken as January, and formulas are evaluated.
 */
final readonly class CarguePaaReader
{
    /** How each heading starts, in order, as TextoPaa::key() reads it. */
    private const array HEADINGS = [
        'CODIGOS UNSPSC', 'DESCRIPCION', 'FECHA ESTIMADA DE INICIO', 'DURACION ESTIMADA', 'MODALIDAD DE SELECCION', 'FUENTE DE LOS RECURSOS',
        'VALOR TOTAL ESTIMADO', 'VALOR ESTIMADO EN LA VIGENCIA', 'SE REQUIEREN VIGENCIAS FUTURAS', 'ESTADO DE SOLICITUD', 'DATOS DE CONTACTO',
    ];

    private const array MONTHS = ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];

    /** The sheet with worked examples the official format brings. */
    private const string EXAMPLE_SHEET = 'EJEMPLO';

    /** The headings are looked for in the first rows and columns only. */
    private const int HEADING_ROWS = 60;

    private const int HEADING_COLUMNS = 6;

    public const int MAX_LINES = 1500;

    /**
     * @param  list<array{code: string, name: string}>  $methods  procurement methods
     * @param  list<array{code: string, name: string}>  $sources  funding sources
     */
    public function __construct(private array $methods, private array $sources)
    {
    }

    /**
     * @return array{lines: list<LineaPaa>, additionalNeeds: int}
     *
     * @throws InvalidCarguePaa
     */
    public function read(Spreadsheet $spreadsheet): array
    {
        [$sheet, $column, $headingRow] = $this->table($spreadsheet);

        $lines = [];
        $additionalNeeds = 0;
        $isAdditional = false;
        for ($row = $headingRow + 1, $last = $sheet->getHighestDataRow(); $row <= $last; $row++) {
            $cells = [];
            foreach (array_keys(self::HEADINGS) as $index) {
                $cells[] = self::value($sheet, $column + $index, $row);
            }
            $first = TextoPaa::key(self::text($cells[0]));
            if (str_ends_with($first, 'NECESIDADES ADICIONALES')) {
                $isAdditional = true;

                continue;
            }
            if ($isAdditional) {
                $additionalNeeds += $first !== '' && $first !== 'DESCRIPCION' ? 1 : 0;

                continue;
            }
            if (self::isBlank($cells)) {
                continue;
            }

            $lines[] = $this->line($row, $cells);
            if (count($lines) > self::MAX_LINES) {
                throw new InvalidCarguePaa('El archivo tiene más de '.self::MAX_LINES.' adquisiciones. Divídalo en varios archivos.');
            }
        }
        if ($lines === []) {
            throw new InvalidCarguePaa('El archivo no tiene adquisiciones planeadas para cargar.');
        }

        return ['lines' => $lines, 'additionalNeeds' => $additionalNeeds];
    }

    /**
     * The sheet, first column and heading row of the acquisitions table.
     *
     * @return array{Worksheet, int, int}
     *
     * @throws InvalidCarguePaa
     */
    private function table(Spreadsheet $spreadsheet): array
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (TextoPaa::key($sheet->getTitle()) === self::EXAMPLE_SHEET) {
                continue;
            }
            for ($row = 1, $last = min(self::HEADING_ROWS, $sheet->getHighestDataRow()); $row <= $last; $row++) {
                for ($column = 1; $column <= self::HEADING_COLUMNS; $column++) {
                    if (str_starts_with(TextoPaa::key(self::text(self::value($sheet, $column, $row))), self::HEADINGS[0])) {
                        $this->assertHeadings($sheet, $column, $row);

                        return [$sheet, $column, $row];
                    }
                }
            }
        }

        throw new InvalidCarguePaa('No se encontró la tabla de adquisiciones planeadas. Use el formato oficial de Colombia Compra Eficiente o la plantilla del sistema.');
    }

    /**
     * @throws InvalidCarguePaa
     */
    private function assertHeadings(Worksheet $sheet, int $column, int $row): void
    {
        foreach (self::HEADINGS as $index => $heading) {
            if (! str_starts_with(TextoPaa::key(self::text(self::value($sheet, $column + $index, $row))), $heading)) {
                throw new InvalidCarguePaa('Las columnas no están en el orden del formato oficial (revise la celda '.Coordinate::stringFromColumnIndex($column + $index).$row.'). Si usó una plantilla anterior del sistema, descárguela de nuevo.');
            }
        }
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function line(int $row, array $cells): LineaPaa
    {
        $text = array_map(self::text(...), $cells);
        $duration = TextoPaa::duration($text[3]);

        return new LineaPaa(
            row: $row,
            codes: TextoPaa::codes($text[0]),
            description: LineaPaa::upper($text[1]),
            month: self::month($text[2]),
            monthText: $text[2],
            months: $duration['months'] ?? 0,
            days: $duration['days'] ?? 0,
            durationText: $text[3],
            method: self::codeOf($this->methods, $text[4]),
            methodText: $text[4],
            source: self::codeOf($this->sources, $text[5]),
            sourceText: $text[5],
            total: TextoPaa::amount($cells[6]),
            currentYear: TextoPaa::amount($cells[7]),
            futureYears: self::option(LineaPaa::FUTURE_YEARS, $text[8]),
            futureStatus: self::option(LineaPaa::FUTURE_STATUSES, $text[9]),
            // "Nombre/Cargo" is stored as "Nombre-Cargo", which the plan's form splits.
            responsible: LineaPaa::upper((string) preg_replace('/\s*\/\s*/', '-', $text[10], 1)),
        );
    }

    private static function month(string $text): int
    {
        $key = TextoPaa::key($text);
        if (preg_match('/^\d{1,2}$/', $key) === 1) {
            return (int) $key <= 12 ? (int) $key : 0;
        }
        $index = array_search($key, self::MONTHS, true);

        return $index === false ? 0 : $index + 1;
    }

    /**
     * The code of the catalog entry with that name (or that code), or ''.
     *
     * @param  list<array{code: string, name: string}>  $catalog
     */
    private static function codeOf(array $catalog, string $text): string
    {
        $key = TextoPaa::key($text);
        foreach ($catalog as $entry) {
            if ($key !== '' && ($key === TextoPaa::key($entry['name']) || $key === $entry['code'])) {
                return $entry['code'];
            }
        }

        return '';
    }

    /**
     * @param  list<string>  $options
     */
    private static function option(array $options, string $text): string
    {
        $key = str_replace(' ', '', TextoPaa::key($text));
        foreach ($options as $option) {
            if ($key === str_replace(' ', '', TextoPaa::key($option))) {
                return $option;
            }
        }

        return '';
    }

    /**
     * A row nobody filled in, although it has lists or a copied formula that
     * gives zero.
     *
     * @param  list<mixed>  $cells
     */
    private static function isBlank(array $cells): bool
    {
        foreach ([0, 1, 2, 3, 4, 5, 10] as $index) {
            if (self::text($cells[$index]) !== '') {
                return false;
            }
        }

        return (float) TextoPaa::amount($cells[6]) === 0.0 && (float) TextoPaa::amount($cells[7]) === 0.0;
    }

    /**
     * The cell's value, with its formula evaluated; the last value Excel
     * saved when the formula cannot be.
     */
    private static function value(Worksheet $sheet, int $column, int $row): mixed
    {
        $address = Coordinate::stringFromColumnIndex($column).$row;
        if (! $sheet->cellExists($address)) {
            return null;
        }
        $cell = $sheet->getCell($address);
        try {
            return $cell->getCalculatedValue();
        } catch (CalculationException) {
            return $cell->getOldCalculatedValue();
        }
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? TextoPaa::line((string) $value) : '';
    }
}
