<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * The thin HTTP controller of a screen, in `app/Http/Controllers/<Modulo>/`.
 * Never in `Controladores/`, which is legacy.
 */
final class MakeControllerCommand extends Command
{
    use GeneratesFiles;

    protected $signature = 'make:controller {module : Business module, e.g. Tesoreria} {name : Screen name, e.g. ReporteRecaudosPorClasificar} {--option= : Menu option the screen hangs from} {--force : Overwrite an existing file}';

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

        $this->writeFromStub("app/Http/Controllers/{$module}/{$class}.php", 'controller', [
            'module' => $module,
            'class' => $class,
            'option' => addslashes($option),
        ]);

        return self::SUCCESS;
    }
}
