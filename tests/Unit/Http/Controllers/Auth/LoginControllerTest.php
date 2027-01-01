<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers\Auth;

use App\Http\Controllers\Auth\IdentityProviderController;
use App\Http\Controllers\Auth\LoginController;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * IDENTITY_MODE=idp: the login page goes straight to the issuer, shows a page
 * only after a failed sign-in, and the password endpoint refuses every attempt.
 */
final class LoginControllerTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
    }

    protected function tearDown(): void
    {
        putenv('IDENTITY_MODE');
        unset($_SERVER['IDENTITY_MODE'], $_ENV['IDENTITY_MODE'], $_POST['usuario'], $_POST['contrasena']);
    }

    public function test_password_logins_are_refused_in_idp_mode(): void
    {
        putenv('IDENTITY_MODE=idp');
        $_POST['usuario'] = 'admin';
        $_POST['contrasena'] = 'secret';

        // The constructor starts the session; the refusal needs nothing from it.
        $controller = (new ReflectionClass(LoginController::class))->newInstanceWithoutConstructor();

        ob_start();
        $controller->loginUser();
        $response = json_decode((string) ob_get_clean(), true);

        $this->assertSame(['status' => false, 'msg' => LoginController::PASSWORD_LOGIN_REFUSED], $response);
    }

    public function test_the_login_page_goes_straight_to_the_issuer_in_idp_mode(): void
    {
        putenv('IDENTITY_MODE=idp');

        $this->assertSame(URL.'/identity/login', LoginController::directSignInUrl([]));
        $this->assertSame(URL.'/identity/login', LoginController::directSignInUrl(['sso' => 'other']));
    }

    public function test_a_failed_sign_in_does_not_start_another_one_by_itself(): void
    {
        putenv('IDENTITY_MODE=idp');
        parse_str((string) parse_url(IdentityProviderController::failedUrl(), PHP_URL_QUERY), $query);

        $this->assertNull(LoginController::directSignInUrl($query));
    }

    public function test_the_password_form_stays_in_legacy_mode(): void
    {
        putenv('IDENTITY_MODE=legacy');

        $this->assertNull(LoginController::directSignInUrl([]));
    }

    public function test_the_idp_page_offers_another_try_and_no_password_form(): void
    {
        $html = self::renderLogin([
            'identity_provider' => true,
            'razon_social' => 'MUNICIPIO DE ACME',
            'sign_in_url' => 'https://acme.test/identity/login',
            'other_account_url' => 'https://acme.test/identity/login?prompt=login',
            'account_url' => 'https://accounts.test',
            'forgot_password_url' => 'https://accounts.test/password/forgot',
            'identity_error' => null,
        ]);

        $this->assertStringNotContainsString('ACME', $html);
        $this->assertStringContainsString('No se pudo ingresar con IDEAL.10. Intente de nuevo.', $html);
        $this->assertStringContainsString('href="https://acme.test/identity/login"', $html);
        $this->assertStringContainsString('href="https://acme.test/identity/login?prompt=login"', $html);
        $this->assertStringContainsString('<a class="idp-link" href="https://accounts.test">Ir a Sus entidades</a>', $html);
        $this->assertStringContainsString('href="https://accounts.test/password/forgot"', $html);
        $this->assertStringContainsString('¿Olvidó su contraseña?', $html);
        $this->assertStringNotContainsString('type="password"', $html);
        $this->assertStringNotContainsString('Nombre de usuario', $html);
        $this->assertStringNotContainsString('login.js', $html);
    }

    public function test_the_idp_page_escapes_what_it_shows_and_names_errors(): void
    {
        $html = self::renderLogin([
            'identity_provider' => true,
            'sign_in_url' => 'https://acme.test/identity/login',
            'other_account_url' => 'https://acme.test/identity/login?prompt=login',
            'account_url' => null,
            'forgot_password_url' => null,
            'identity_error' => '<script>alert(1)</script> no tiene acceso & no se pudo ingresar.',
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('no tiene acceso &amp; no se pudo ingresar.', $html);
        $this->assertStringNotContainsString('¿Olvidó su contraseña?', $html);
        $this->assertStringNotContainsString('Sus entidades', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function renderLogin(array $data): string
    {
        ob_start();
        (static function (array $data): void {
            require dirname(__DIR__, 5).'/Vistas/Auth/login.php';
        })($data);

        return (string) ob_get_clean();
    }
}
