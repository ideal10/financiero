<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\MenuOption;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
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

    public function test_a_logged_in_user_without_the_option_map_goes_on_untouched(): void
    {
        $_SESSION = ['login' => true, 'permisos' => ['r' => '1']];

        $this->assertSame('next', $this->handle('tesoreria/recaudos/buscar')->getContent());
        $this->assertSame(['login' => true, 'permisos' => ['r' => '1']], $_SESSION);
    }

    /**
     * What is left of a session that was lost: only what the tenancy writes.
     */
    public function test_a_script_is_told_that_the_session_ended(): void
    {
        $_SESSION = ['tenant_id' => 'cubarral', 'codigo_dominio' => 'x'];

        foreach ([['POST', null], ['POST', 'empty'], ['GET', 'empty']] as [$method, $destination]) {
            $response = $this->handle('mipg/procesos/tareas/buscar', $method, $destination);

            $this->assertSame(401, $response->getStatusCode());
            $this->assertSame(['status' => false, 'msg' => MenuOption::SESSION_ENDED], json_decode((string) $response->getContent(), true));
        }
    }

    #[RunInSeparateProcess]
    public function test_a_page_goes_to_the_login_when_the_session_ended(): void
    {
        define('URL', 'http://app');
        $_SESSION = ['tenant_id' => 'cubarral'];

        foreach ([['GET', null], ['GET', 'document'], ['POST', 'document']] as [$method, $destination]) {
            $response = $this->handle('mipg/procesos/tareas/buscar', $method, $destination);

            $this->assertSame([302, URL], [$response->getStatusCode(), $response->headers->get('Location')]);
        }
    }

    private function handle(string $option, string $method = 'GET', ?string $destination = null): Response
    {
        $request = Request::create('/x', $method);
        if ($destination !== null) {
            $request->headers->set('Sec-Fetch-Dest', $destination);
        }

        return (new MenuOption())->handle($request, fn () => new Response('next'), $option);
    }
}
