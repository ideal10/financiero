<?php

declare(strict_types=1);

namespace App\Audit;

/**
 * What a record looked like, for the detail of its audit entry: its columns
 * as label/value pairs and its lines as table rows, in the labels staff
 * read. Recorders take one before and one after a change and pass them to
 * AuditDetail::changes(), or one after a create to an AuditDetail.
 *
 *     $fields = AuditSnapshot::fields($row, ['fecha' => 'Fecha', 'valor' => 'Valor']);
 */
final class AuditSnapshot
{
    /**
     * @param  object|array<string, mixed>|null  $row  a database row; null gives every label empty
     * @param  array<string, string>  $labels  column => label, in the order they are shown
     * @return array<string, string> label => value
     */
    public static function fields(object|array|null $row, array $labels): array
    {
        $row = (array) ($row ?? []);
        $fields = [];
        foreach ($labels as $column => $label) {
            $fields[$label] = self::text($row[$column] ?? null);
        }

        return $fields;
    }

    /**
     * @param  iterable<object|array<string, mixed>>  $rows
     * @param  array<string, string>  $labels  column => heading
     * @return list<list<string>> one row per line, one cell per column
     */
    public static function lines(iterable $rows, array $labels): array
    {
        $lines = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $lines[] = array_map(static fn (string $column): string => self::text($row[$column] ?? null), array_keys($labels));
        }

        return $lines;
    }

    /**
     * A value as text: a decimal number with two decimals and comma
     * thousands, anything else as it is stored ('' for NULL and zero dates).
     */
    public static function text(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '0000-00-00' => '',
            is_float($value) => AuditDetail::amount($value),
            is_bool($value) => $value ? 'Sí' : 'No',
            default => trim((string) $value),
        };
    }
}
