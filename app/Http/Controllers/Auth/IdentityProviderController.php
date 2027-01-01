<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Identity\IdentityConfig;
use App\Identity\IdentityMode;
use App\Identity\Oidc\OidcSignIn;
use App\Identity\Oidc\SignInFailed;
use App\Identity\OpenSession;
use App\Identity\User;
use App\Navigation\UserMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Sign-in through the central AMS issuer (IDENTITY_MODE=idp): `identity/login`
 * sends the browser to AMS, `identity/callback` comes back with the code and
 * opens the same session the password login opens. In legacy mode the first
 * leads to the password form and the second is not found.
 * A failure returns to the login page with its message (`identity_error`) and
 * `?sso=failed`, which keeps that page from starting another sign-in.
 */
final class IdentityProviderController
{
    public const string ERROR_KEY = 'identity_error';

    public const string ID_TOKEN_KEY = 'identity_id_token';

    /** `auth/login?sso=failed` shows what failed; plain `auth/login` signs in at once. */
    public const string FAILED_PARAMETER = 'sso';

    public const string FAILED_VALUE = 'failed';

    /**
     * `?prompt=login` asks for the account again even with an issuer session,
     * for someone whose current account may not enter.
     *
     * AMS's "Abrir Financiero" opens this address without knowing the mode. In
     * legacy mode it ends the open session, which may be another person's on a
     * shared computer, and shows the password form.
     */
    public function redirect(Request $request): RedirectResponse
    {
        self::startSession();

        if (IdentityConfig::acceptsPasswordLogin()) {
            LogoutController::endSession();

            return new RedirectResponse(URL.'/auth/login');
        }

        try {
            $issuerUrl = OidcSignIn::forRequest()->begin($_SESSION, askForAccount: $request->query('prompt') === 'login');
        } catch (SignInFailed $e) {
            // The login page would send a session that is open to the home page.
            OpenSession::forgetUser();

            return self::backToLogin($e->getMessage(), $e);
        }

        session_write_close();
        try {
            LoginController::updateDatabase();
        } catch (Throwable $e) {
            // The next sign-in tries again; this one goes on.
            error_log('Could not bring the database up to date: '.$e->getMessage());
        }

        return new RedirectResponse($issuerUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        if (IdentityConfig::acceptsPasswordLogin()) {
            throw new NotFoundHttpException();
        }
        self::startSession();
        $state = $request->query('state');
        if (is_string($state) && isset($_SESSION[OidcSignIn::SESSION_KEY][$state])) {
            // On a shared computer the session may still be another person's: whoever
            // comes back from AMS, signed in or refused, must not go on with it.
            OpenSession::forgetUser();
        }

        try {
            $signedIn = OidcSignIn::forRequest()->complete($request->query(), $_SESSION);
        } catch (SignInFailed $e) {
            return self::backToLogin($e->getMessage(), $e);
        }

        if (! self::entityAllows($signedIn->user)) {
            return self::backToLogin('La entidad no se encuentra al día con los pagos para el acceso autorizado del sistema. Comuníquese de inmediato con el encargado.');
        }

        session_regenerate_id(true);
        self::openSession($signedIn->user);
        $_SESSION[self::ID_TOKEN_KEY] = $signedIn->idToken;

        return new RedirectResponse(URL.'/principal/inicio');
    }

    /**
     * Where to send the browser after the local session ended: the issuer's
     * logout (which comes back to the login page) in idp mode, else the login
     * page. Without an ID token (a session from before idp mode) the issuer's
     * session ends too: left open, the login page would sign them in again.
     */
    public static function afterLogoutUrl(?string $idToken): string
    {
        $loginPage = URL.'/auth/login';

        if (IdentityConfig::mode() !== IdentityMode::Idp) {
            return $loginPage;
        }

        try {
            return OidcSignIn::forRequest()->logoutUrl($idToken, $loginPage) ?? self::failedUrl();
        } catch (Throwable) {
            return self::failedUrl();
        }
    }

    /**
     * The login page, showing that the sign-in failed instead of starting one.
     */
    public static function failedUrl(): string
    {
        return URL.'/auth/login?'.self::FAILED_PARAMETER.'='.self::FAILED_VALUE;
    }

    /**
     * As the password login: a suspended entity (`configbasica.estado` not
     * `S`) only lets the Ideal 10 support account in.
     */
    private static function entityAllows(User $user): bool
    {
        return (configBasica()['estado'] ?? '') === 'S' || $user->localId === User::SUPPORT_ID;
    }

    /**
     * The session the password login opens (LoginController::loginUser()).
     */
    private static function openSession(User $user): void
    {
        require_once BASE_URL.'/Modelos/Auth/LoginModel.php';

        $_SESSION['id'] = (string) $user->localId;
        (new \LoginModel())->sessionLogin($user->localId);
        $_SESSION['login'] = true;
        $_SESSION[UserMenu::SESSION_KEY] = time();
    }

    private static function backToLogin(string $message, ?Throwable $cause = null): RedirectResponse
    {
        if ($cause?->getPrevious() !== null) {
            error_log('Sign-in through AMS failed: '.$cause->getPrevious()->getMessage());
        }

        $_SESSION[self::ERROR_KEY] = $message;

        return new RedirectResponse(self::failedUrl());
    }

    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
