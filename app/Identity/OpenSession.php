<?php

declare(strict_types=1);

namespace App\Identity;

use App\Database;
use App\Identity\Legacy\LegacyUserDirectory;
use App\Identity\Oidc\OidcSignIn;
use App\Storage\FileServer;
use RuntimeException;

/**
 * Takes the signed-in user out of the session of this browser.
 */
final class OpenSession
{
    private static bool $isChecked = false;

    /**
     * In idp mode, signs out a user who could not enter today (deactivated,
     * deleted or without a role), so that deactivating someone also ends the
     * session they have open. The pages' own login checks do the rest. It asks
     * the database once per request; a question it cannot answer signs nobody
     * out. In legacy mode an open session stays, as always.
     *
     * Call it wherever a session is read, after Tenancy::guardSession().
     */
    public static function endIfRevoked(): void
    {
        if (self::$isChecked || session_status() !== PHP_SESSION_ACTIVE || ! FileServer::isLoggedIn($_SESSION)) {
            return;
        }
        self::$isChecked = true;

        try {
            if (IdentityConfig::acceptsPasswordLogin()) {
                return;
            }
            // Not Identity::users(): that one would hold a connection for the whole request.
            $user = (new LegacyUserDirectory(Database::mysqli()))->byLocalId((int) ($_SESSION['idusuario'] ?? $_SESSION['id'] ?? 0));
        } catch (RuntimeException) {
            return;
        }

        if ($user === null || ! $user->canSignIn()) {
            self::forgetUser();
        }
    }

    /**
     * Only the tenant and the sign-ins started in other tabs stay.
     */
    public static function forgetUser(): void
    {
        $_SESSION = array_intersect_key($_SESSION, array_flip(['tenant_id', 'codigo_dominio', OidcSignIn::SESSION_KEY]));
    }
}
