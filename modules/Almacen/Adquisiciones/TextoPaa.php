<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use Illuminate\Support\Str;

/**
 * How the texts of a procurement plan sheet are compared and read: without
 * accents, case, punctuation or repeated spaces, since every entity types
 * them its own way ("SELECCIÓN_ABREVIADA", "20 dìas", "Enero ").
 */
final class TextoPaa
{
    /**
     * "Selección_ abreviada " as "SELECCION ABREVIADA".
     */
    public static function key(string $text): string
    {
        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', strtoupper(Str::ascii($text))));
    }

    /**
     * One line, single spaces.
     */
    public static function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{A0}", ' ', $text)));
    }

    /**
     * The UNSPSC codes of a cell or field, however they are separated
     * (spaces, line breaks, commas, hyphens). A repeated one is a typing
     * mistake and is taken once.
     *
     * @return list<string>
     */
    public static function codes(string $text): array
    {
        return array_values(array_unique(preg_split('/[\s,;\-\/\x{A0}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }

    /**
     * "12 meses", "345 dìas", "2 años" or "3 meses y 15 días" as months and
     * days; a number alone is months, as the official heading asks. Null
     * when it reads as nothing.
     *
     * @return array{months: int, days: int}|null
     */
    public static function duration(string $text): ?array
    {
        $key = TextoPaa::key($text);
        if (preg_match('/^\d{1,4}$/', $key) === 1) {
            return ['months' => (int) $key, 'days' => 0];
        }
        if (preg_match('/^(\d{1,4} ?(ANO|MES|DIA)[A-Z]*( Y)? ?)+$/', $key) !== 1) {
            return null;
        }

        preg_match_all('/(\d{1,4}) ?(ANO|MES|DIA)/', $key, $parts, PREG_SET_ORDER);
        $months = 0;
        $days = 0;
        foreach ($parts as [, $amount, $unit]) {
            match ($unit) {
                'ANO' => $months += 12 * (int) $amount,
                'MES' => $months += (int) $amount,
                'DIA' => $days += (int) $amount,
            };
        }

        return ['months' => $months, 'days' => $days];
    }

    /**
     * A cell's amount rounded to cents: numbers as they come, and text such
     * as "$ 1.500.000,50" or "1,500,000.50". Null when it is not an amount.
     */
    public static function amount(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }
        $text = is_string($value) ? (string) preg_replace('/[\s$\x{A0}]+/u', '', $value) : '';

        return match (true) {
            preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $text) === 1 => round((float) str_replace(['.', ','], ['', '.'], $text), 2),
            preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $text) === 1 => round((float) str_replace(',', '', $text), 2),
            preg_match('/^-?\d+([.,]\d+)?$/', $text) === 1 => round((float) str_replace(',', '.', $text), 2),
            default => null,
        };
    }
}
