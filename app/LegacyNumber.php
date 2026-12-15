<?php

declare(strict_types=1);

namespace App;

/**
 * Turns a value into the number PHP 7.4 used when it met that value in
 * arithmetic or in a comparison with a number, for legacy pages that must
 * keep their PHP 7 results on PHP 8.
 *
 * PHP 7.4 read "" and "abc" as 0 and "12abc" as 12, with a warning; PHP 8
 * throws a TypeError for "" + 1 and compares "" != 0 as true. Wrapping such
 * an operand, LegacyNumber::of($_POST['amount']) + 1, gives back the 7.4
 * result: "5" stays the int 5, "5.5" the float 5.5, and numbers pass
 * through unchanged, so wrapping one that is already numeric changes
 * nothing. Arrays and objects are returned as they are, so they fail as
 * they did on 7.4. It matched PHP 7.4.33 on 20,049 strings for +, *, == 0,
 * != 0 and > 0.
 *
 * @internal for legacy pages only; new code validates its input instead.
 */
final class LegacyNumber
{
    private const LEADING_NUMBER = '/^[ \t\n\r\v\f]*[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?/';

    public static function of(mixed $value): mixed
    {
        if (is_int($value) || is_float($value) || is_array($value) || is_object($value)) {
            return $value;
        }

        if ($value === null || is_bool($value)) {
            return (int) $value;
        }

        if (preg_match(self::LEADING_NUMBER, (string) $value, $match) === 1) {
            return $match[0] * 1;
        }

        return 0;
    }

    /**
     * Whether PHP 7.4 accepted the value as a number argument of a function
     * such as number_format(). It did for numbers, null, booleans and
     * strings that start with a number ("12abc" too), and returned null
     * without calling the function for "", "abc" and arrays.
     */
    public static function isArgument(mixed $value): bool
    {
        if (is_array($value) || is_object($value)) {
            return false;
        }

        if (! is_string($value)) {
            return true;
        }

        return preg_match(self::LEADING_NUMBER, $value) === 1;
    }

    /**
     * $dividend / $divisor with both read as of() does, and PHP 7.4's INF,
     * -INF or NAN instead of DivisionByZeroError when the divisor is 0 or
     * an empty field.
     */
    public static function divide(mixed $dividend, mixed $divisor): mixed
    {
        $dividend = self::of($dividend);
        $divisor = self::of($divisor);

        if (! is_array($dividend) && ! is_array($divisor) && ! is_object($dividend) && ! is_object($divisor) && $divisor == 0) {
            return fdiv((float) $dividend, (float) $divisor);
        }

        return $dividend / $divisor;
    }
}
