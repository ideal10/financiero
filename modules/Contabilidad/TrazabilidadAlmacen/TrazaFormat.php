<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

/**
 * How the warehouse traceability screens print dates and values: d/m/Y and
 * two decimals with comma decimals and dot thousands (1.234,00), as the other
 * redesigned screens do; and numbers read from FLOAT and DOUBLE columns as
 * the legacy pages printed them.
 */
final class TrazaFormat
{
    /**
     * A number column as the legacy pages printed it: a whole float (a FLOAT
     * or DOUBLE id read through a prepared statement) without decimals.
     */
    public static function number(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value && abs($value) < 1e15) {
            return (string) (int) $value;
        }

        return (string) $value;
    }

    public static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }

    public static function amount(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}
