<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Closure;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Reads the warehouse articles of a filled inventory template
 * (PlantillaInventarioSpreadsheet), as the legacy controller's
 * carguePlantillaInventario() did: from row 5 to the last row with a code,
 * skipping empty rows; the name and unit come from the article, the
 * quantity and unit value from the sheet (formulas evaluated, "1.234,56"
 * and "1234,56" read as 1234.56), and the total is worked out again.
 *
 * Kept: a quantity or unit value must be a number with at most two
 * decimals, and one wrong row rejects the whole sheet with every row's
 * errors.
 *
 * Deliberate difference, with a test: an unknown code is an error (the
 * legacy reader loaded it with an empty name and unit).
 */
final readonly class PlantillaInventarioReader
{
    /**
     * @param  Closure(string): (array{code: string, name: string, unit: string}|null)  $article
     */
    public function __construct(private Closure $article)
    {
    }

    /**
     * @return array{items: list<array{article_code: string, description: string, unit: string, quantity: float, unit_value: float, total: float}>, errors: list<array{row: int, errors: list<string>}>}
     */
    public function read(Spreadsheet $spreadsheet): array
    {
        $sheet = $spreadsheet->getSheet(0);
        $last = PlantillaInventarioSpreadsheet::FIRST_ROW - 1;
        for ($row = $sheet->getHighestRow(); $row >= PlantillaInventarioSpreadsheet::FIRST_ROW; $row--) {
            if (trim((string) $sheet->getCell('A'.$row)->getValue()) !== '') {
                $last = $row;
                break;
            }
        }

        $items = [];
        $errors = [];
        for ($row = PlantillaInventarioSpreadsheet::FIRST_ROW; $row <= $last; $row++) {
            $code = trim((string) $sheet->getCell('A'.$row)->getValue());
            $quantity = self::number($sheet->getCell('D'.$row)->getCalculatedValue());
            $unitValue = self::number($sheet->getCell('E'.$row)->getCalculatedValue());
            if ($code === '' && $quantity === '' && $unitValue === '' && self::number($sheet->getCell('F'.$row)->getCalculatedValue()) === '') {
                continue;
            }

            $article = $code === '' ? null : ($this->article)($code);
            $rowErrors = [];
            if ($code === '') {
                $rowErrors[] = 'El código de inventario es obligatorio.';
            } elseif ($article === null) {
                $rowErrors[] = "El código de inventario {$code} no existe.";
            }
            array_push($rowErrors, ...self::amountErrors($quantity, 'La cantidad', 'a'), ...self::amountErrors($unitValue, 'El valor unitario', 'o'));
            if ($rowErrors !== []) {
                $errors[] = ['row' => $row, 'errors' => $rowErrors];

                continue;
            }

            $items[] = [
                'article_code' => $code,
                'description' => $article['name'],
                'unit' => $article['unit'],
                'quantity' => round((float) $quantity, 2),
                'unit_value' => round((float) $unitValue, 2),
                'total' => round((float) $quantity * (float) $unitValue, 2),
            ];
        }

        return ['items' => $errors === [] ? $items : [], 'errors' => $errors];
    }

    /**
     * @return list<string>
     */
    private static function amountErrors(string $value, string $field, string $ending): array
    {
        if ($value === '') {
            return ["{$field} es obligatori{$ending}."];
        }
        if (! is_numeric($value)) {
            return ["{$field} debe ser numéric{$ending}."];
        }
        if (abs((float) $value - round((float) $value, 2)) > 0.000001) {
            return ["{$field} solo puede tener máximo dos decimales."];
        }

        return [];
    }

    /**
     * A cell's number as text: thousand separators, spaces and currency
     * signs dropped, a decimal comma read as a point; '' when empty.
     */
    private static function number(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $value = str_replace([' ', "\u{A0}"], '', trim((string) $value));
        if ($value === '' || is_numeric($value)) {
            return $value;
        }
        if (str_contains($value, '.') && str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        return (string) preg_replace('/[^0-9.\-]/', '', $value);
    }
}
