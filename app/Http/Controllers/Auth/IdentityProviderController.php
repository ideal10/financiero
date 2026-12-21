<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Identity\IdentityConfig;
use App\Identity\IdentityMode;
use App\Identity\Oidc\OidcSignIn;
use App\Identity\Oidc\SignInFailed;
use App\Identity\User;
use App\Navigation\UserMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Sign-in through the central AMS issuer (IDENTITY_MODE=idp): `identity/login`
 * sends the browser to AMS, `identity/callback` comes back with the code and
 * opens the same session the password login opens. Not found in legacy mode.
 * A failure returns to the login page with its message (`identity_error`).
 */
final class IdentityProviderController
{
    public const string ERROR_KEY = 'identity_error';

    public const string ID_TOKEN_KEY = 'identity_id_token';

    public function redirect(): RedirectResponse
    {
        $this->ensureIdpMode();
        self::startSession();

        try {
            return new RedirectResponse(OidcSignIn::forRequest()->begin($_SESSION));
        } catch (SignInFailed $e) {
            return self::backToLogin($e->getMessage(), $e);
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        $this->ensureIdpMode();
        self::startSession();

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
     * logout (which comes back to the login page) in idp mode with an ID
     * token, else the login page.
     */
    public static function afterLogoutUrl(?string $idToken): string
    {
        $loginPage = URL.'/auth/login';

        if ($idToken === null || $idToken === '' || IdentityConfig::mode() !== IdentityMode::Idp) {
            return $loginPage;
        }

        try {
            return OidcSignIn::forRequest()->logoutUrl($idToken, $loginPage) ?? $loginPage;
        } catch (Throwable) {
            return $loginPage;
        }
    }

    private function ensureIdpMode(): void
    {
        if (IdentityConfig::mode() !== IdentityMode::Idp) {
            throw new NotFoundHttpException();
        }
    }

    /**
     * As the password login: a suspended entity (`configbasica.estado` not
     * `S`) only lets the Ideal 10 support account (id 1) in.
     */
    private static function entityAllows(User $user): bool
    {
        return (configBasica()['estado'] ?? '') === 'S' || $user->localId === 1;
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

        return new RedirectResponse(URL.'/auth/login');
    }

    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
