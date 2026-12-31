<?php

declare(strict_types=1);

namespace App\Pdf;

use NumberFormatter;

/** A number in Spanish words, as a document writes an amount before its figures. */
final class AmountInWords
{
    /** "veintiún", the form that goes before a noun, not "veintiuno". */
    public static function number(int $number): string
    {
        $words = (string) (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format($number);

        // ICU puts soft hyphens inside the long words; TCPDF could print them.
        return (string) preg_replace(['/\x{00AD}/u', '/veintiuno$/u', '/uno$/u'], ['', 'veintiún', 'un'], $words);
    }

    /** "un millón de pesos", "diez mil pesos", "un peso" */
    public static function pesos(int $amount): string
    {
        $words = self::number($amount);

        return $words.(preg_match('/mill(ón|ones)$/u', $words) === 1 ? ' de' : '').($amount === 1 ? ' peso' : ' pesos');
    }
}
