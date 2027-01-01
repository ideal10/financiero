<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;

/**
 * Ends the session and sends the user to the login page. The legacy class did
 * this in its constructor; any URL under auth/logout still logs out. A user
 * who signed in through AMS (IDENTITY_MODE=idp) is signed out there too, and
 * AMS sends them back to the login page.
 */
final class LogoutController
{
    public function __invoke(): RedirectResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $idToken = $_SESSION[IdentityProviderController::ID_TOKEN_KEY] ?? null;
        self::endSession();

        return new RedirectResponse(IdentityProviderController::afterLogoutUrl(is_string($idToken) ? $idToken : null));
    }

    /**
     * Ends the started session.
     */
    public static function endSession(): void
    {
        session_unset();
        session_destroy();
    }
}
