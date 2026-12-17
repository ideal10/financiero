<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\MenuOption;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

final class MenuOptionTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function test_it_leaves_the_option_permissions_in_the_session(): void
    {
        $_SESSION = [
            'opciones_permisos' => ['tesoreria/recaudos/buscar' => ['r' => '1', 'modulo' => '4']],
            'permisos' => ['r' => '0', 'modulo' => 'previous request'],
        ];

        $response = $this->handle('tesoreria/recaudos/buscar');

        $this->assertSame('next', $response->getContent());
        $this->assertSame(['r' => '1', 'modulo' => '4'], $_SESSION['permisos']);
    }

    public function test_an_option_the_menu_does_not_have_leaves_no_permissions(): void
    {
        $_SESSION = ['opciones_permisos' => [], 'permisos' => ['r' => '1']];

        $this->handle('servicios-publicos/procesos/recaudo-doce/buscar');

        $this->assertNull($_SESSION['permisos'], 'not the previous request\'s value');
    }

    public function test_without_the_option_map_nothing_is_touched(): void
    {
        $_SESSION = ['permisos' => ['r' => '1']];

        $this->handle('tesoreria/recaudos/buscar');

        $this->assertSame(['permisos' => ['r' => '1']], $_SESSION);
    }

    private function handle(string $option): Response
    {
        return (new MenuOption())->handle(Request::create('/x'), fn () => new Response('next'), $option);
    }
}
