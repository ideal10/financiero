<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;

/**
 * Ends the session and sends the user to the login page. The legacy class did
 * this in its constructor; any URL under auth/logout still logs out.
 */
final class LogoutController
{
    public function __invoke(): RedirectResponse
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();

        return new RedirectResponse(URL.'/auth/login');
    }
}
