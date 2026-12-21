<?php

declare(strict_types=1);

namespace App\Identity;

use RuntimeException;

/**
 * Reads the identity settings from the environment (`.env`, loaded by app/Helpers.php).
 */
final class IdentityConfig
{
    /**
     * IDENTITY_MODE: `legacy` (the default when unset or empty) or `idp`.
     * An unrecognized value throws rather than falling back, so a typo cannot
     * silently keep or drop a login method.
     *
     * @throws RuntimeException when IDENTITY_MODE is not a known mode
     */
    public static function mode(): IdentityMode
    {
        return self::parseMode(env('IDENTITY_MODE'));
    }

    /**
     * @throws RuntimeException when $value is not a known mode
     */
    public static function parseMode(?string $value): IdentityMode
    {
        $value = strtolower(trim($value ?? ''));

        if ($value === '') {
            return IdentityMode::Legacy;
        }

        return IdentityMode::tryFrom($value)
            ?? throw new RuntimeException("IDENTITY_MODE must be legacy or idp, got: {$value}");
    }
}
