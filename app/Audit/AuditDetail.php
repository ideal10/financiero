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
