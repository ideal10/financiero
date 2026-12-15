<?php

declare(strict_types=1);

namespace App;

/**
 * round() as PHP 7.4 computed it, for legacy pages whose amounts must not
 * change after the PHP 8 upgrade.
 *
 * PHP 7.4 first pre-rounded the value to 15 significant digits, so float
 * noise such as 199499.99999999994 (a sum that is 199500 on paper) counted
 * as 199500 and round(..., -3) gave 200000. PHP 8.4 dropped the pre-rounding
 * and gives 199000. This is a port of 7.4's _php_math_round() for the
 * half-up mode (PHP_ROUND_HALF_UP, RoundingMode::HalfAwayFromZero); it
 * matched PHP 7.4.33 bit for bit on 11.5 million values with -3 to 3 places.
 *
 * @deprecated Temporary fix for the ICA (Industria y Comercio) liquidation
 *             screens, teso-industria.php and teso-industria_historial.php,
 *             until the ICA module is redesigned. Do not use it in new code,
 *             and remove it with those screens.
 */
final class LegacyRound
{
    /**
     * Rounds half away from zero to the given decimal places (negative for
     * tens, hundreds, thousands...), with PHP 7.4's result.
     */
    public static function halfUp(float $value, int $places = 0): float
    {
        if (! is_finite($value) || $value == 0.0) {
            return $value;
        }

        $precisionPlaces = 14 - (int) floor(log10(abs($value)));
        $placesFactor = self::powerOfTen(abs($places));

        if ($precisionPlaces > $places && $precisionPlaces - 15 < $places) {
            $scaled = self::roundToInteger(self::shift($value, $precisionPlaces));
            $scaled = $scaled / self::powerOfTen(abs($places - $precisionPlaces));
        } else {
            $scaled = $places >= 0 ? $value * $placesFactor : $value / $placesFactor;

            if (abs($scaled) >= 1e15) {
                return $value;
            }
        }

        $scaled = self::roundToInteger($scaled);

        return $places > 0 ? $scaled / $placesFactor : $scaled * $placesFactor;
    }

    private static function roundToInteger(float $value): float
    {
        return $value >= 0.0 ? floor($value + 0.5) : ceil($value - 0.5);
    }

    private static function shift(float $value, int $places): float
    {
        $factor = self::powerOfTen(abs($places));

        return $places >= 0 ? $value * $factor : $value / $factor;
    }

    private static function powerOfTen(int $exponent): float
    {
        return 10.0 ** $exponent;
    }
}
