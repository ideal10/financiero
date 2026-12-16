<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * The classes every feature starts with: entity, filters, repository and
 * exception, plus a recorder and a report on request. The controller is not
 * part of it (it lives outside modules/): use make:controller.
 */
final class MakeFeatureCommand extends Command
{
    protected $signature = 'make:feature {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name of the entity, e.g. Recaudo} {--recorder : Also create the writer} {--report : Also create the report} {--no-test : Do not create the tests} {--force : Overwrite existing files}';

    protected $description = 'Create the starting classes of a feature in modules/<Module>/<Feature>';

    public function handle(): int
    {
        $roles = ['make:entity', 'make:filters', 'make:repository', 'make:exception'];
        if ($this->option('recorder')) {
            $roles[] = 'make:recorder';
        }
        if ($this->option('report')) {
            $roles[] = 'make:report';
        }

        $arguments = [
            'module' => $this->argument('module'),
            'feature' => $this->argument('feature'),
            'name' => $this->argument('name'),
            '--no-test' => (bool) $this->option('no-test'),
            '--force' => (bool) $this->option('force'),
        ];

        foreach ($roles as $role) {
            $code = $this->call($role, $arguments);
            if ($code !== self::SUCCESS) {
                return $code;
            }
        }

        return self::SUCCESS;
    }
}
