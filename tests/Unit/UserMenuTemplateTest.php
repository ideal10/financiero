<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Navigation\UserMenu;
use ErrorException;
use PHPUnit\Framework\TestCase;

/**
 * Renders Vistas/Templates/Components/userMenu.php, the list of the user menu
 * under the header photo, turning every PHP warning or notice into a failure.
 */
final class UserMenuTemplateTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        $_SESSION = [];
    }

    private function render(): string
    {
        $userMenuUrl = 'http://demo.test/financiero';
        ob_start();
        require dirname(__DIR__, 2).'/Vistas/Templates/Components/userMenu.php';

        return (string) ob_get_clean();
    }

    public function test_it_shows_when_the_session_started_instead_of_the_page_load_time(): void
    {
        $_SESSION[UserMenu::SESSION_KEY] = strtotime('2026-12-18 16:39:02');

        $html = $this->render();

        $this->assertStringContainsString('<li class="user-menu-session">', $html);
        $this->assertStringContainsString('<span>Sesión iniciada</span>', $html);
        $this->assertStringContainsString((string) UserMenu::sessionStarted($_SESSION[UserMenu::SESSION_KEY]), $html);
        $this->assertStringNotContainsString('Hora ingreso', $html);
    }

    public function test_a_session_started_before_the_login_kept_its_start_shows_no_note(): void
    {
        $this->assertStringNotContainsString('user-menu-session', $this->render());
    }

    public function test_the_whole_row_of_each_action_is_clickable(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('<li class="dropdown-item d-flex align-items-center justify-between" onclick="location.href=&#039;http://demo.test/financiero/administracion/sistema/usuarios/perfil&#039;">', $html);
        $this->assertStringContainsString('<li class="dropdown-item d-flex align-items-center justify-between" onclick="location.href=&#039;http://demo.test/financiero/auth/logout&#039;">', $html);
        $this->assertStringContainsString('<span>Cerrar sesión</span>', $html);
        $this->assertStringNotContainsString('<a ', $html);
    }

    public function test_not_even_the_super_user_gets_the_navigation_settings(): void
    {
        $_SESSION['id'] = 1;
        $html = $this->render();

        $this->assertStringNotContainsString('Navegación', $html);
        $this->assertStringNotContainsString('/administracion/sistema/opcion/buscar', $html);
    }

    public function test_it_ends_with_the_deployed_version(): void
    {
        putenv('APP_VERSION=2026-12-18 8c75d1d');
        try {
            $html = $this->render();
        } finally {
            putenv('APP_VERSION');
        }

        $this->assertMatchesRegularExpression('~<li class="user-menu-version">Ideal 10 · versión del 18/12/2026 · 8c75d1d</li>\s*</ul>\s*$~', $html);
    }

    public function test_a_checkout_without_a_version_shows_no_version_line(): void
    {
        $this->assertStringNotContainsString('user-menu-version', $this->render());
    }

    public function test_the_three_headers_share_it(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertStringContainsString("require __DIR__.'/userMenu.php';", (string) file_get_contents($root.'/Vistas/Templates/Components/topBar.php'));
        $this->assertStringContainsString("require __DIR__.'/Components/topBar.php';", (string) file_get_contents($root.'/Vistas/Templates/headerAdmin.php'));
        $this->assertStringContainsString("require __DIR__.'/Components/topBar.php';", (string) file_get_contents($root.'/Vistas/Templates/legacyHeader.php'));
        $this->assertStringContainsString("require __DIR__.'/Vistas/Templates/Components/userMenu.php';", (string) file_get_contents($root.'/funciones.inc'));
    }
}
