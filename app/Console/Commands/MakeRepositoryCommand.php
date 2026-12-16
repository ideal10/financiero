<?php

declare(strict_types=1);

namespace App\Console\Commands;

/**
 * Create a read-only repository in a feature folder
 */
final class MakeRepositoryCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:repository {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name, e.g. Recaudo} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create a read-only repository in a feature folder';

    protected function stub(): string
    {
        return 'repository';
    }

    protected function suffix(): string
    {
        return 'Repository';
    }
}
