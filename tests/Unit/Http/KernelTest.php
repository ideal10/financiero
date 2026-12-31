<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Foundation\Application;
use App\Http\Controllers\FallbackDemo\SampleController;
use App\Http\Kernel;
use App\Http\Routing\LegacyOutputResponse;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The HTTP kernel over the real routes/: named routes with injected
 * dependencies and named parameters, explicit binding, Route::resource, and
 * the exceptions it turns into responses.
 */
#[RunTestsInSeparateProcesses]
final class KernelTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 3);
        require_once $root.'/tests/fixtures/routing/SampleController.php';
        require_once $root.'/Librerias/core/Autoload.php';
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
        if (! defined('BASE_URL')) {
            define('BASE_URL', $root);
        }
        $this->app = Application::configure($root);
        /** @var Router $router */
        $router = $this->app->make('router');
        $router->middleware('web')->group(function (Router $router): void {
            $router->get('demo/show/{id}/{tipo?}', [SampleController::class, 'show']);
            $router->post('demo/store', [SampleController::class, 'store']);
            $router->get('demo/legacy', [SampleController::class, 'legacy']);
            $router->get('demo/fails/{code}', fn (string $code) => abort((int) $code, 'Sin permiso'));
            $router->get('demo/missing', fn () => throw new ModelNotFoundException());
            $router->bind('bodega', fn (string $value) => $value === '0' ? throw new ModelNotFoundException() : ['codigo' => $value]);
            $router->get('demo/bodegas/{bodega}', fn (array $bodega) => $bodega);
            $router->resource('demo/cuentas', SampleResourceController::class)->only(['index', 'show', 'update']);
        });
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function test_a_named_route_passes_its_parameters_by_name_and_injects_the_constructor(): void
    {
        $this->assertSame(['id' => '15', 'tipo' => 'IngresosX', 'greeting' => 'hola'], $this->json('DEMO/Show/15/IngresosX'));
        $this->assertSame(['id' => '0', 'tipo' => 'todos', 'greeting' => 'hola'], $this->json('demo/show/0/'), '0, capitals and a trailing slash match');
    }

    public function test_a_redirected_route_goes_from_the_root_of_the_application(): void
    {
        $this->assertSame('http://app/gestion-humana/procesos/nomina/pagos/crear?tipo=retroactivo', $this->handle('gestion-humana/procesos/nomina/retroactivos')->headers->get('Location'));
        $this->assertSame('http://app/principal/inicio', $this->handle('no/existe')->headers->get('Location'));
    }

    public function test_a_validation_failure_answers_422_with_the_first_message(): void
    {
        $response = $this->handle('demo/store', 'POST', ['nombre' => 'demasiado largo']);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame([
            'status' => false,
            'msg' => 'El campo nombre no debe tener más de 5 caracteres.',
            'errors' => ['nombre' => ['El campo nombre no debe tener más de 5 caracteres.']],
        ], json_decode((string) $response->getContent(), true));
        $this->assertSame(['nombre' => 'Caja'], $this->json('demo/store', 'POST', ['nombre' => 'Caja']));
    }

    public function test_an_action_that_echoes_gets_a_response_that_sends_nothing_more(): void
    {
        $this->assertInstanceOf(LegacyOutputResponse::class, $this->handle('demo/legacy'));
    }

    public function test_explicit_binding_resolves_the_parameter_and_a_missing_model_goes_home(): void
    {
        $this->assertSame(['codigo' => '4'], $this->json('demo/bodegas/4'));
        $this->assertRedirectsHome($this->handle('demo/bodegas/0'));
        $this->assertRedirectsHome($this->handle('demo/missing'));
    }

    public function test_route_resource_maps_the_verbs_to_the_actions(): void
    {
        $this->assertSame(['action' => 'index'], $this->json('demo/cuentas'));
        $this->assertSame(['action' => 'show', 'cuenta' => '12'], $this->json('demo/cuentas/12'));
        $this->assertSame(['action' => 'update', 'cuenta' => '12', 'nombre' => 'Caja'], $this->json('demo/cuentas/12', 'PUT', ['nombre' => 'Caja']));
        $this->assertRedirectsHome($this->handle('demo/cuentas/12', 'DELETE'), 'a verb the resource does not take');
    }

    public function test_http_errors_unknown_urls_and_missing_assets(): void
    {
        $forbidden = $this->handle('demo/fails/403');
        $this->assertSame(403, $forbidden->getStatusCode());
        $this->assertSame('Sin permiso', $forbidden->getContent());
        $this->assertRedirectsHome($this->handle('demo/fails/404'));
        $this->assertRedirectsHome($this->handle('no/existe/nada'));
        $this->assertSame(404, $this->handle('assets/img/no-existe.png')->getStatusCode());
    }

    public function test_the_old_module_shortcuts_redirect(): void
    {
        $response = $this->handle('teso-principal');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://app/principal/modulo/tesoreria', $response->headers->get('Location'));
    }

    public function test_route_and_url_helpers_use_the_application_url(): void
    {
        $this->app->make('router')->get('demo/named/{id}', fn () => null)->name('demo.named');
        $this->app->make('router')->getRoutes()->refreshNameLookups();

        $this->assertSame('http://app/demo/named/3', route('demo.named', ['id' => 3]));
        $this->assertSame('http://app/tesoreria/x', url('tesoreria/x'));
        $this->assertSame($this->app, app());
    }

    private function assertRedirectsHome(Response $response, string $message = ''): void
    {
        $this->assertSame(302, $response->getStatusCode(), $message);
        $this->assertSame('http://app/principal/inicio', $response->headers->get('Location'), $message);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function json(string $url, string $method = 'GET', array $data = []): array
    {
        $response = $this->handle($url, $method, $data);
        $this->assertInstanceOf(JsonResponse::class, $response, (string) $response->getContent());

        return $response->getData(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handle(string $url, string $method = 'GET', array $data = []): Response
    {
        $request = Request::create('/'.$url, $method, $data);
        $request->attributes->set(Kernel::LEGACY_URL, $url);

        return $this->app->make(Kernel::class)->handle($request);
    }
}

final class SampleResourceController extends \App\Http\Controllers\Controller
{
    public function __construct()
    {
    }

    /** @return array<string, string> */
    public function index(): array
    {
        return ['action' => 'index'];
    }

    /** @return array<string, string> */
    public function show(string $cuenta): array
    {
        return ['action' => 'show', 'cuenta' => $cuenta];
    }

    /** @return array<string, string> */
    public function update(Request $request, string $cuenta): array
    {
        return ['action' => 'update', 'cuenta' => $cuenta, 'nombre' => (string) $request->input('nombre')];
    }
}
