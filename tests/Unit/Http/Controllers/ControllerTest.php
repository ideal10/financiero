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

        // A floor so the loop cannot pass by finding nothing; it drops as screens leave their legacy model.
        $this->assertGreaterThan(50, $models);
    }

    public function test_an_action_is_loaded_first_and_nothing_returned_becomes_a_response_that_sends_nothing(): void
    {
        $controller = $this->controller();

        $response = $controller->callAction('ver', ['id' => '15']);

        $this->assertTrue($controller->loaded);
        $this->assertSame('15', $controller->received);
        $this->assertInstanceOf(LegacyOutputResponse::class, $response, 'an action returning nothing echoed its output');
        $this->assertSame(['ok' => true], $controller->callAction('data', []));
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
