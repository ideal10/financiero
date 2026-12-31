<?php

declare(strict_types=1);

namespace App\Money;

use InvalidArgumentException;

/**
 * Money as whole cents in an int, so amounts are added and compared exactly:
 * a float sum drifts (0.1 + 0.2), and bcmath is not installed. Convert where
 * the amount enters and where it is stored, and keep cents in between.
 *
 * The accounting columns are DOUBLE, which holds every amount up to LIMIT
 * exactly; what is beyond it is refused.
 */
final class Cents
{
    /** 2^53: from here on a DOUBLE skips whole numbers. */
    private const int LIMIT = 9_007_199_254_740_992;

    /**
     * An amount written with up to two decimals ("665000", "-12.5").
     *
     * @throws InvalidArgumentException when it is not one, or has fractions of a cent
     */
    public static function fromString(string $amount): int
    {
        if (preg_match('/^(-?)(\d{1,14})(?:\.(\d{1,2})0*)?$/D', $amount, $parts) !== 1) {
            throw new InvalidArgumentException("«{$amount}» no es un valor en pesos con dos decimales a lo sumo.");
        }
        $cents = (int) $parts[2] * 100 + (int) str_pad($parts[3] ?? '', 2, '0');

        return self::within($parts[1] === '-' ? -$cents : $cents);
    }

    /**
     * The nearest cent of a number that may carry float noise or fractions of
     * a cent: a DOUBLE column, or a computed amount.
     *
     * @throws InvalidArgumentException when it is not a number
     */
    public static function nearest(int|float|string $amount): int
    {
        if (! is_numeric($amount) || ! is_finite((float) $amount) || abs((float) $amount) > self::LIMIT / 100) {
            throw new InvalidArgumentException('No es un valor en pesos.');
        }
        if (is_int($amount)) {
            return $amount * 100;
        }

        return self::within((int) round(round((float) $amount, 2) * 100));
    }

    /**
     * Decimal text: whole pesos without decimals, as the bridge contract
     * writes them, and two decimals otherwise.
     */
    public static function toString(int $cents): string
    {
        $pesos = intdiv(abs($cents), 100);
        $rest = abs($cents) % 100;

        return ($cents < 0 ? '-' : '').$pesos.($rest === 0 ? '' : sprintf('.%02d', $rest));
    }

    /**
     * @param  array<int>  $cents
     *
     * @throws InvalidArgumentException when the sum is beyond what can be stored exactly
     */
    public static function sum(array $cents): int
    {
        return self::within(array_sum($cents));
    }

    private static function within(int|float $cents): int
    {
        return is_int($cents) && abs($cents) <= self::LIMIT ? $cents : throw new InvalidArgumentException('El valor es demasiado grande.');
    }
}
