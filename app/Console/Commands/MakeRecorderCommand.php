<?php

declare(strict_types=1);

namespace App\Console\Commands;

/**
 * Create a one-transaction writer in a feature folder
 */
final class MakeRecorderCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:recorder {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name, e.g. Recaudo} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create a one-transaction writer in a feature folder';

    protected function stub(): string
    {
        return 'recorder';
    }

    protected function suffix(): string
    {
        return 'Recorder';
    }
}
