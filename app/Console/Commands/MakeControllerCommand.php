<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * The thin HTTP controller of a screen, in `app/Http/Controllers/<Modulo>/`,
 * and with `--route` its route in `routes/<modulo>.php`.
 */
final class MakeControllerCommand extends Command
{
    use GeneratesFiles;

    protected $signature = 'make:controller {module : Business module, e.g. Tesoreria} {name : Screen name, e.g. ReporteRecaudosPorClasificar} {--option= : Menu option the screen hangs from} {--route= : URL the screen answers at, e.g. tesoreria/reporte-recaudos} {--resource : A resource controller (index, create, store, show, edit, update, destroy) registered with Route::resource} {--model= : With --resource, the Eloquent model its actions receive by route model binding, e.g. Modules\\Almacen\\Bodegas\\Bodega} {--force : Overwrite an existing file}';

    protected $description = 'Create a thin controller in app/Http/Controllers/<Module>';

    public function handle(): int
    {
        $module = (string) $this->argument('module');
        $name = (string) $this->argument('name');

        if (! $this->validNames($module, $name)) {
            return self::FAILURE;
        }

        $class = $this->withSuffix($name, 'Controller');
        $option = (string) ($this->option('option') ?: 'TODO-menu-option');

        // Existing route files are named in lower case (serviciospublicos.php); new ones in snake case.
        $routes = is_file($this->basePath().'/routes/'.strtolower($module).'.php') ? strtolower($module) : Str::snake($module);
        $resource = (bool) $this->option('resource');
        $model = ltrim((string) $this->option('model'), '\\');
        $variable = $model === '' ? 'id' : Str::camel(class_basename($model));
        $written = $this->writeFromStub("app/Http/Controllers/{$module}/{$class}.php", $resource ? 'controller.resource' : 'controller', [
            'module' => $module,
            'class' => $class,
            'option' => addslashes($option),
            'routes' => $routes,
            'modelImport' => $model === '' ? '' : "use {$model};\n",
            'modelParam' => $model === '' ? 'string $id' : class_basename($model).' $'.$variable,
            'modelVariable' => '$'.$variable,
        ]);

        $route = trim(strtolower((string) $this->option('route')), '/');
        if ($written && $route !== '') {
            $controller = "App\\Http\\Controllers\\{$module}\\{$class}";
            $this->registerRoute($routes, $route, $resource
                ? "Route::resource('{$route}', \\{$controller}::class)->parameters(['".basename($route)."' => '{$variable}']);"
                : "Route::get('{$route}', [\\{$controller}::class, 'index']);");
        }

        return self::SUCCESS;
    }

    /**
     * Appends the screen's route to routes/<module>.php (created when the
     * module has none yet). Routes match in any case (App\Http\Routing\Route);
     * values the action needs are named parameters (`ver/{consecutivo}`).
     */
    private function registerRoute(string $routes, string $route, string $definition): void
    {
        $files = new Filesystem();
        $relativePath = "routes/{$routes}.php";
        $path = $this->basePath().'/'.$relativePath;
        if (! $files->exists($path)) {
            $files->ensureDirectoryExists(dirname($path));
            $files->put($path, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n");
        }

        $files->append($path, $definition."\n");
        $this->components->info("Registered {$route} in {$relativePath}");
    }
}
