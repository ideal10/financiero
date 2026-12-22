<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Foundation\Application;
use App\Http\Controllers\Administracion\Reportes\AuditoriaController;
use App\Http\Controllers\FallbackDemo\SampleController;
use App\Http\Kernel;
use App\Http\Routing\Fallback;
use App\Providers\RouteServiceProvider;
use App\Providers\ValidationServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * The automatic `/<Folder>/<Class>/<method>/<arg>…` URLs: each segment after
 * the method is one argument, class-typed parameters are injected, only the
 * concrete controller's public methods are callable, and the controller's
 * middleware runs.
 */
#[RunTestsInSeparateProcesses]
final class FallbackTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3).'/fixtures/routing/SampleController.php';
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
        $this->root = sys_get_temp_dir().'/fallback-'.bin2hex(random_bytes(4));
        (new Filesystem())->ensureDirectoryExists($this->root.'/app/Http/Controllers/FallbackDemo');
        touch($this->root.'/app/Http/Controllers/FallbackDemo/SampleController.php');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->root);
        Container::setInstance(null);
        $_SESSION = [];
    }

    public function test_it_resolves_the_real_controllers_segment_by_segment(): void
    {
        $fallback = new Fallback(new Application(dirname(__DIR__, 4)));

        $this->assertSame([AuditoriaController::class, 'getDetalle', ['5']], $fallback->resolve('Administracion/Reportes/Auditoria/getDetalle/5'));
        $this->assertSame([AuditoriaController::class, 'getDetalle', ['5', 'x']], $fallback->resolve('administracion/reportes/auditoria.php/getdetalle/5/x'));
        $this->assertSame([AuditoriaController::class, 'getDetalle', []], $fallback->resolve('/Administracion//Reportes/Auditoria/getDetalle/'));
        $this->assertNull($fallback->resolve('Auth/Logout/x'), 'not a Controller');
    }

    public function test_only_public_methods_the_concrete_controller_declares_are_callable(): void
    {
        $fallback = new Fallback(new Application($this->root));

        $this->assertSame([SampleController::class, 'show', ['1']], $fallback->resolve('FallbackDemo/Sample/show/1'));
        $this->assertNull($fallback->resolve('FallbackDemo/Sample'), 'no method: the class name no longer stands in');
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/missing'));
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/hidden'), 'protected');
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/staticHelper'));
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/__construct'));
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/load'), 'the base controller');
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/callAction'), 'Illuminate');
        $this->assertNull($fallback->resolve('FallbackDemo/Sample/middleware'), 'Illuminate');
        $this->assertNull($fallback->resolve('No/Existe/nada'));
    }

    public function test_segments_become_arguments_and_class_types_are_injected(): void
    {
        $_SESSION = ['login' => true];
        $this->assertSame(['id' => '7', 'tipo' => 'ingresos', 'greeting' => 'hola'], $this->json('FallbackDemo/Sample/show/7/ingresos'));
        $this->assertSame(['id' => '7', 'tipo' => 'todos', 'greeting' => 'hola'], $this->json('FallbackDemo/Sample/show/7'));
        $this->assertSame(['id' => '', 'tipo' => 'todos', 'greeting' => 'hola'], $this->json('FallbackDemo/Sample/show'), 'a missing string argument is empty, as the old $params');
        $this->assertSame(['id' => '9', 'method' => 'POST', 'permisos' => null], $this->json('FallbackDemo/Sample/inject/9', 'POST'));
        $this->assertSame(['total' => 3], $this->json('FallbackDemo/Sample/count/3'));
    }

    public function test_a_required_argument_that_cannot_be_filled_goes_home(): void
    {
        $response = $this->dispatch('FallbackDemo/Sample/count');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://app/principal/inicio', $response->headers->get('Location'));
    }

    public function test_the_menu_option_of_the_controller_applies_to_its_automatic_urls(): void
    {
        $_SESSION = ['opciones_permisos' => ['demo/opcion' => ['r' => '1']], 'permisos' => ['r' => '0']];

        $this->assertSame(['r' => '1'], $this->json('FallbackDemo/Sample/inject/9')['permisos']);
        $_SESSION = [];
    }

    public function test_the_controller_middleware_runs_for_its_methods(): void
    {
        $this->assertSame('guarded', $this->dispatch('FallbackDemo/Sample/guarded')->headers->get('X-Sample'));
        $this->assertNull($this->dispatch('FallbackDemo/Sample/show/1')->headers->get('X-Sample'));
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $url, string $method = 'GET'): array
    {
        $response = $this->dispatch($url, $method);
        $this->assertInstanceOf(JsonResponse::class, $response, (string) $response->getContent());

        return $response->getData(true);
    }

    private function dispatch(string $url, string $method = 'GET'): \Symfony\Component\HttpFoundation\Response
    {
        $app = new Application($this->root);
        $app->register(ValidationServiceProvider::class);
        $app->register(RouteServiceProvider::class);
        $app->boot();
        $request = Request::create('/'.$url, $method);
        $request->attributes->set(Kernel::LEGACY_URL, $url);

        return $app->make(Kernel::class)->handle($request);
    }
}
