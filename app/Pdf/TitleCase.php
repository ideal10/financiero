<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * Turns the upper-case names stored by the legacy screens ("DEPÓSITOS EN
 * INSTITUCIONES FINANCIERAS") into title case for printing ("Depósitos en
 * Instituciones Financieras"), leaving Spanish connectors in lower case
 * unless they open the text.
 */
final class TitleCase
{
    /** @var list<string> */
    private const array CONNECTORS = [
        'a', 'al', 'con', 'de', 'del', 'e', 'el', 'en', 'la', 'las', 'lo', 'los',
        'o', 'para', 'por', 'sin', 'u', 'un', 'una', 'y',
    ];

    public static function convert(string $text): string
    {
        $words = preg_split('/(\s+)/u', trim($text), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];

        $converted = [];
        foreach ($words as $position => $word) {
            $lower = mb_strtolower($word);
            $converted[] = $position > 0 && in_array($lower, self::CONNECTORS, true)
                ? $lower
                : mb_convert_case($lower, MB_CASE_TITLE);
        }

        return implode('', $converted);
    }

    /**
     * convert() for text written mostly in upper case ("PROYECTO DE VÍAS
     * -1.2.1-Ingresos corrientes"); text written mostly in lower case is left
     * as it was, keeping its acronyms.
     */
    public static function fromUpperCase(string $text): string
    {
        $upper = preg_match_all('/\p{Lu}/u', $text);
        $lower = preg_match_all('/\p{Ll}/u', $text);

        return $upper > $lower ? self::convert($text) : trim($text);
    }
}
