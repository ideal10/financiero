<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\Administracion\Reportes\AuditoriaController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\General\InicioController;
use App\Http\Controllers\Tesoreria\Pagos\PagoTerceros\PagoTercerosController;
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

    public function test_actions_get_the_legacy_params_and_the_menu_permission(): void
    {
        $controller = new class () extends Controller {
            public mixed $received = null;

            public function __construct()
            {
            }

            public function load(): void
            {
            }

            public function ver($params): void
            {
                $this->received = $params;
            }
        };
        $_SESSION = ['opciones_permisos' => ['x/ver' => ['ruta' => 'x/ver']]];

        $controller->dispatchLegacy('ver', '15,abc', 'x/ver/');

        $this->assertSame('15,abc', $controller->received);
        $this->assertSame(['ruta' => 'x/ver'], $_SESSION['permisos']);
        $_SESSION = [];
    }
}
