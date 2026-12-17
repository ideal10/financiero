<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Http\Routing\MenuPermission;
use PHPUnit\Framework\TestCase;

final class MenuPermissionTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function test_nothing_happens_without_the_menu_options_in_the_session(): void
    {
        MenuPermission::apply('tesoreria/pagos/terceros/crear/');

        $this->assertArrayNotHasKey('permisos', $_SESSION);
    }

    public function test_the_option_equal_to_the_route_wins(): void
    {
        $_SESSION['opciones_permisos'] = [
            'tesoreria/pagos/terceros/crear' => ['ruta' => 'tesoreria/pagos/terceros/crear', 'r' => 1],
        ];

        MenuPermission::apply('tesoreria/pagos/terceros/crear/');

        $this->assertSame(['ruta' => 'tesoreria/pagos/terceros/crear', 'r' => 1], $_SESSION['permisos']);
    }

    public function test_an_option_under_the_same_parent_gives_the_first_option_naming_that_parent(): void
    {
        $_SESSION['opciones_permisos'] = [
            'contabilidad/otra' => ['ruta' => 'contabilidad/otra'],
            'tesoreria/pagos/terceros/buscar' => ['ruta' => 'tesoreria/pagos/terceros/buscar'],
        ];

        MenuPermission::apply('tesoreria/pagos/terceros/crear/');

        $this->assertSame(['ruta' => 'tesoreria/pagos/terceros/buscar'], $_SESSION['permisos']);
    }

    public function test_no_matching_option_leaves_the_permissions_as_they_were(): void
    {
        $_SESSION['opciones_permisos'] = ['contabilidad/otra/cosa' => ['ruta' => 'contabilidad/otra/cosa']];
        $_SESSION['permisos'] = 'anterior';

        MenuPermission::apply('tesoreria/pagos/terceros/crear/');

        $this->assertSame('anterior', $_SESSION['permisos']);
    }

    public function test_an_automatic_url_compares_with_its_two_trailing_slashes(): void
    {
        $_SESSION['opciones_permisos'] = [
            'tesoreria/pagos/terceros/crear' => ['ruta' => 'tesoreria/pagos/terceros/crear'],
        ];

        MenuPermission::apply('tesoreria/pagos/terceros/crear//');

        $this->assertNull($_SESSION['permisos'] ?? null);
    }
}
