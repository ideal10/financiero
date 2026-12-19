<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

/**
 * The DIAN check digit of a NIT, as the legacy screen's
 * calcularDigitoVerificacion() worked it out: each digit, from the right,
 * times 3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71; the sum
 * modulo 11, and 11 minus it when it is above 1.
 */
final class DigitoVerificacion
{
    private const array WEIGHTS = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];

    /**
     * @param  string  $nit  digits only, at most 15
     */
    public static function of(string $nit): ?int
    {
        if (preg_match('/^\d{1,15}$/', $nit) !== 1) {
            return null;
        }

        $sum = 0;
        foreach (array_reverse(str_split($nit)) as $position => $digit) {
            $sum += (int) $digit * self::WEIGHTS[$position];
        }
        $rest = $sum % 11;

        return $rest > 1 ? 11 - $rest : $rest;
    }
}
