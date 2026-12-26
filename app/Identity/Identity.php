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
 * Built once per request, for the mode IdentityConfig reads.
 */
final class Identity
{
    private static ?UserDirectory $users = null;

    /**
     * In idp mode users are still read from `usuarios` until `user_access`
     * replaces it (phase 5); AMS subjects resolve through `identity_subjects`.
     */
    public static function users(): UserDirectory
    {
        return self::$users ??= match (IdentityConfig::mode()) {
            IdentityMode::Legacy => new LegacyUserDirectory(Database::mysqli()),
            IdentityMode::Idp => new SubjectLinkedUserDirectory(
                new LegacyUserDirectory(Database::mysqli()),
                new DatabaseSubjectLinks(Database::mysqli()),
            ),
        };
    }

    /**
     * Replaces the directory for the rest of the request; null rebuilds it
     * from the configuration on next use. For tests.
     */
    public static function useUsers(?UserDirectory $users): void
    {
        self::$users = $users;
    }
}
