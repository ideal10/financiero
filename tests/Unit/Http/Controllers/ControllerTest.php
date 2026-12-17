<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Foundation\Application;
use App\Http\Controllers\Administracion\Reportes\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\General\InicioController;
use App\Http\Controllers\Tesoreria\Pagos\PagoTerceros\PagoTercerosController;
use App\Http\Routing\LegacyOutputResponse;
use App\Providers\ValidationServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class ControllerTest extends TestCase
{
    public function test_the_legacy_path_is_the_old_controladores_file(): void
    {
        $this->assertSame('Controladores/Tesoreria/Pagos/PagoTerceros/PagoTerceros.php', PagoTercerosController::legacyPath());
        $this->assertSame('Controladores/General/Inicio.php', InicioController::legacyPath());
        $this->assertSame('Controladores/Administracion/Reportes/Auditoria.php', AuditoriaController::legacyPath());
    }

    #[RunInSeparateProcess]
    public function test_every_moved_controller_finds_the_view_folder_and_model_its_old_path_gave(): void
    {
        $root = dirname(__DIR__, 4);
        chdir($root);
        require_once $root.'/Librerias/core/Autoload.php';
        if (! defined('BASE_URL')) {
            define('BASE_URL', $root);
        }
        $models = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/app/Http/Controllers', \FilesystemIterator::SKIP_DOTS)) as $file) {
            $relative = substr($file->getPathname(), strlen($root.'/app/Http/Controllers/'), -4);
            if (! str_ends_with($relative, 'Controller') || $relative === 'Controller') {
                continue;
            }
            /** @var class-string<Controller> $class */
            $class = 'App\\Http\\Controllers\\'.str_replace('/', '\\', $relative);
            if (! is_subclass_of($class, Controller::class)) {
                continue;
            }

            $this->assertSame('Controladores/'.substr($relative, 0, -strlen('Controller')).'.php', $class::legacyPath());
            if (is_file($root.'/'.str_replace(['Controladores', '.php'], ['Modelos', 'Model.php'], $class::legacyPath()))) {
                $models++;
            }
        }

        $this->assertGreaterThan(100, $models);
    }

    public function test_an_action_gets_its_arguments_and_the_menu_permission_of_the_matched_route(): void
    {
        $controller = $this->controller();
        $container = new Container();
        Container::setInstance($container);
        $route = new Route(['GET'], 'x/ver/{id?}', []);
        $container->instance(Route::class, $route);
        $container->instance('request', Request::create('/x/ver/15'));
        $_SESSION = ['opciones_permisos' => ['x/ver' => ['ruta' => 'x/ver']]];

        $response = $controller->callAction('ver', ['id' => '15']);

        $this->assertTrue($controller->loaded);
        $this->assertSame('15', $controller->received);
        $this->assertSame(['ruta' => 'x/ver'], $_SESSION['permisos']);
        $this->assertInstanceOf(LegacyOutputResponse::class, $response, 'an action returning nothing echoed its output');
        $this->assertSame(['ok' => true], $controller->callAction('data', []));
        $_SESSION = [];
        Container::setInstance(null);
    }

    public function test_the_permission_route_is_the_fixed_part_of_the_route_or_the_fallback_url(): void
    {
        $this->assertSame('tesoreria/recaudos/ver/', Controller::permissionRouteFor(new Route(['GET'], 'tesoreria/recaudos/ver/{id?}', []), 'x'));
        $this->assertSame('a/b/', Controller::permissionRouteFor(new Route(['GET'], 'A/B', []), 'x'));
        $fallback = (new Route(['GET'], '{fallbackPlaceholder}', []))->fallback();
        $this->assertSame('tesoreria/x/getdata/7//', Controller::permissionRouteFor($fallback, 'Tesoreria/X/getData.php/7'));
    }

    public function test_validate_returns_the_validated_values_or_throws_with_spanish_messages(): void
    {
        $app = new Application(dirname(__DIR__, 4));
        $app->register(ValidationServiceProvider::class);
        $controller = $this->controller();

        $this->assertSame(['nombre' => 'Caja'], $controller->check(['nombre' => 'Caja', 'otro' => 1], ['nombre' => 'required|string']));

        try {
            $controller->check([], ['nombre' => 'required']);
            $this->fail('validation passed');
        } catch (ValidationException $e) {
            $this->assertSame(['nombre' => ['El campo nombre es obligatorio.']], $e->errors());
        } finally {
            Container::setInstance(null);
        }
    }

    private function controller(): Controller
    {
        return new class () extends Controller {
            public mixed $received = null;

            public bool $loaded = false;

            public function __construct()
            {
            }

            public function load(): void
            {
                $this->loaded = true;
            }

            public function ver(string $id = ''): void
            {
                $this->received = $id;
            }

            /** @return array{ok: bool} */
            public function data(): array
            {
                return ['ok' => true];
            }

            /**
             * @param  array<string, mixed>  $data
             * @param  array<string, string>  $rules
             * @return array<string, mixed>
             */
            public function check(array $data, array $rules): array
            {
                return $this->validate($data, $rules);
            }
        };
    }
}
