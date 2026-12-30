<?php

declare(strict_types=1);

namespace App\Stylebook;

/**
 * Amounts for a stylebook screen, which writes them in the browser.
 */
final class Amounts
{
    /**
     * The row with those amounts in cents, rounded here because the browser
     * rounds the half cents another way.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public static function rounded(array $row, array $keys): array
    {
        foreach ($keys as $key) {
            $row[$key] = round((float) $row[$key], 2) + 0.0; // + 0.0 turns -0.0 into 0
        }

        return $row;
    }
}
