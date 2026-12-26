<?php

declare(strict_types=1);

namespace App\Identity;

use App\Database;
use App\Identity\Legacy\LegacyUserDirectory;

/**
 * Entry point for legacy pages: `Identity::users()->byDocument($cc)` instead
 * of a query on `usuarios`. New classes take a UserDirectory in their
 * constructor instead, and their caller passes Identity::users().
 *
 * Built once per request.
 */
final class Identity
{
    private static ?UserDirectory $users = null;

    public static function users(): UserDirectory
    {
        return self::$users ??= new LegacyUserDirectory(Database::mysqli());
    }

    /**
     * Replaces the directory for the rest of the request; null rebuilds it
     * on next use. For tests.
     */
    public static function useUsers(?UserDirectory $users): void
    {
        self::$users = $users;
    }
}
