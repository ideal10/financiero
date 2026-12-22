<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers\Auth;

use App\Http\Controllers\Auth\LoginController;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * IDENTITY_MODE=idp: the login page only offers "Ingresar con IDEAL.10" and
 * the password endpoint refuses every attempt.
 */
final class LoginControllerTest extends TestCase
{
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

    public function test_the_idp_page_has_no_password_form(): void
    {
        $html = self::renderLogin([
            'identity_provider' => true,
            'razon_social' => 'MUNICIPIO DE ACME',
            'logo_url' => 'https://acme.test/logo.png',
            'sign_in_url' => 'https://acme.test/identity/login',
            'forgot_password_url' => 'https://accounts.test/password/forgot',
            'identity_error' => null,
        ]);

        $this->assertStringContainsString('Bienvenido a MUNICIPIO DE ACME', $html);
        $this->assertStringContainsString('href="https://acme.test/identity/login"', $html);
        $this->assertStringContainsString('Ingresar con IDEAL<span>.10</span>', $html);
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
            'razon_social' => '<script>alert(1)</script>',
            'logo_url' => '',
            'sign_in_url' => 'https://acme.test/identity/login',
            'forgot_password_url' => null,
            'identity_error' => 'Su cuenta no tiene acceso & no se pudo ingresar.',
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('Su cuenta no tiene acceso &amp; no se pudo ingresar.', $html);
        $this->assertStringNotContainsString('¿Olvidó su contraseña?', $html);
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
