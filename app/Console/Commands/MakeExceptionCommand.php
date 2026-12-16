<?php

declare(strict_types=1);

namespace App\Console\Commands;

/**
 * Create an Invalid<Name> domain exception in a feature folder
 */
final class MakeExceptionCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:exception {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name, e.g. Recaudo} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create an Invalid<Name> domain exception in a feature folder';

    protected function stub(): string
    {
        return 'exception';
    }

    protected function prefix(): string
    {
        return 'Invalid';
    }
}
