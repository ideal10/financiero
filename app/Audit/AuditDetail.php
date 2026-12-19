<?php

declare(strict_types=1);

namespace App\Audit;

/**
 * What the detail window of Administración › Reportes › Auditoría shows of
 * an entry: a list of label/value pairs and a table. It is stored in
 * `auditoria.detalle` as the JSON that report reads, whose rows are cells
 * joined with "|".
 */
final readonly class AuditDetail
{
    private const string SEPARATOR = '|';

    /**
     * @param  array<string, string>  $header  label => value
     * @param  list<string>  $columns
     * @param  list<list<string>>  $rows  one cell per column
     */
    public function __construct(
        public array $header,
        public array $columns = [],
        public array $rows = [],
    ) {
    }

    /** The value a field shows when it is empty. */
    public const string EMPTY = '(vacío)';

    /**
     * The detail of an edit: the $context pairs (what identifies the record),
     * then each field whose value changed as "before → after" (fields that
     * did not change are left out), and a table of the lines added and
     * removed, with "Cambio" (Agregada / Eliminada) as its first column. A
     * line counts as changed when any of its cells did: it shows as removed
     * with its old cells and added with its new ones. When nothing changed it
     * says so.
     *
     * @param  array<string, string>  $context  label => value
     * @param  array<string, string>  $before  label => value as it was
     * @param  array<string, string>  $after  label => value as it is saved
     * @param  list<string>  $columns  the lines' columns
     * @param  list<list<string>>  $linesBefore
     * @param  list<list<string>>  $linesAfter
     */
    public static function changes(array $context, array $before, array $after, array $columns = [], array $linesBefore = [], array $linesAfter = []): self
    {
        $header = $context;
        foreach ($after as $label => $value) {
            $old = $before[$label] ?? '';
            if (trim($old) !== trim($value)) {
                $header[$label] = self::shown($old).' → '.self::shown($value);
            }
        }
        foreach (array_diff_key($before, $after) as $label => $value) {
            $header[$label] = self::shown($value).' → '.self::EMPTY;
        }

        $removed = $linesBefore;
        $added = [];
        foreach ($linesAfter as $line) {
            $index = array_search($line, $removed, true);
            if ($index === false) {
                $added[] = $line;
            } else {
                unset($removed[$index]);
            }
        }
        $rows = [
            ...array_map(static fn (array $line): array => ['Eliminada', ...$line], array_values($removed)),
            ...array_map(static fn (array $line): array => ['Agregada', ...$line], $added),
        ];

        if (count($header) === count($context) && $rows === []) {
            $header['Cambios'] = 'Ninguno';
        }

        return new self($header, $rows === [] ? [] : ['Cambio', ...$columns], $rows);
    }

    /**
     * A money amount as the audit shows it: comma thousands, two decimals.
     */
    public static function amount(float $value): string
    {
        return number_format($value, 2);
    }

    private static function shown(string $value): string
    {
        return trim($value) === '' ? self::EMPTY : $value;
    }

    /**
     * The report's format: {"cabecera": ["label|value"], "detalle":
     * {"columnas": [...], "contenido": ["cell|cell"]}}. A "|" inside a value
     * becomes "/" so it does not split the cell.
     */
    public function toJson(): string
    {
        $header = [];
        foreach ($this->header as $label => $value) {
            $header[] = self::row([(string) $label, $value]);
        }

        return json_encode([
            'cabecera' => $header,
            'detalle' => [
                'columnas' => $this->columns,
                'contenido' => array_map(self::row(...), $this->rows),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<string>  $cells
     */
    private static function row(array $cells): string
    {
        return implode(self::SEPARATOR, array_map(fn (string $cell): string => str_replace(self::SEPARATOR, '/', $cell), $cells));
    }
}
