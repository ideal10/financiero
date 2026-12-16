<?php

declare(strict_types=1);

namespace App\Console\Commands;

/**
 * Create a filters value object (fromInput) in a feature folder
 */
final class MakeFiltersCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:filters {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name, e.g. Recaudo} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create a filters value object (fromInput) in a feature folder';

    protected function stub(): string
    {
        return 'filters';
    }

    protected function suffix(): string
    {
        return 'Filters';
    }
}
