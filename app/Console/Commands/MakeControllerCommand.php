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

    protected $signature = 'make:controller {module : Business module, e.g. Tesoreria} {name : Screen name, e.g. ReporteRecaudosPorClasificar} {--option= : Menu option the screen hangs from} {--route= : URL the screen answers at, e.g. tesoreria/reporte-recaudos} {--force : Overwrite an existing file}';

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
        $written = $this->writeFromStub("app/Http/Controllers/{$module}/{$class}.php", 'controller', [
            'module' => $module,
            'class' => $class,
            'option' => addslashes($option),
            'routes' => $routes,
        ]);

        $route = trim(strtolower((string) $this->option('route')), '/');
        if ($written && $route !== '') {
            $this->registerRoute($routes, $route, "App\\Http\\Controllers\\{$module}\\{$class}");
        }

        return self::SUCCESS;
    }

    /**
     * Appends the screen's route to routes/<module>.php (created when the
     * module has none yet). The legacy router matched route names in lower
     * case and passed the rest of the URL as `$params`, so routes do the same.
     */
    private function registerRoute(string $routes, string $route, string $class): void
    {
        $files = new Filesystem();
        $relativePath = "routes/{$routes}.php";
        $path = $this->basePath().'/'.$relativePath;
        if (! $files->exists($path)) {
            $files->ensureDirectoryExists(dirname($path));
            $files->put($path, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n");
        }

        $files->append($path, "Route::any('{$route}/{params?}', [\\{$class}::class, 'index'])->where('params', '.*');\n");
        $this->components->info("Registered {$route} in {$relativePath}");
    }
}
