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
     * Whether staff may sign in with a Financiero username and password: only
     * in legacy mode. In idp mode the central AMS issuer is the only way in.
     *
     * @throws RuntimeException when IDENTITY_MODE is not a known mode
     */
    public static function acceptsPasswordLogin(): bool
    {
        return self::mode() === IdentityMode::Legacy;
    }

    /**
     * The issuer's "¿Olvidó su contraseña?" page (`{IDENTITY_ISSUER}/password/forgot`),
     * where people create or change their central password; null without
     * IDENTITY_ISSUER.
     */
    public static function forgotPasswordUrl(): ?string
    {
        $issuer = self::accountUrl();

        return $issuer === null ? null : $issuer.'/password/forgot';
    }

    /**
     * The issuer's own page, "Sus entidades", where people verify which user
     * of each entity is theirs; null without IDENTITY_ISSUER.
     */
    public static function accountUrl(): ?string
    {
        $issuer = rtrim(trim((string) env('IDENTITY_ISSUER')), '/');

        return $issuer === '' ? null : $issuer;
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
