<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * The user menu under the photo in the header (Vistas/Templates/Components/userMenu.php).
 */
final class UserMenu
{
    /** Where the login leaves the moment the session started (a Unix timestamp). */
    public const string SESSION_KEY = 'sesion_iniciada';

    /**
     * When the session started, as the menu shows it: "18/12/2026 · 4:39 p. m.".
     * The menu used to print the time of each page load as "Hora ingreso", in
     * a 12-hour clock without a. m./p. m.
     *
     * @param  mixed  $startedAt  $_SESSION[self::SESSION_KEY]
     * @return string|null null for a session started before the login kept it
     */
    public static function sessionStarted(mixed $startedAt): ?string
    {
        if (! is_int($startedAt) || $startedAt <= 0) {
            return null;
        }

        return date('d/m/Y', $startedAt).' · '.date('g:i', $startedAt).' '.(date('G', $startedAt) < 12 ? 'a. m.' : 'p. m.');
    }
}
