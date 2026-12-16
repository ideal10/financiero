<?php

declare(strict_types=1);

namespace App\Console\Commands;

/**
 * Create an entity value object (fromRow/toArray) in a feature folder
 */
final class MakeEntityCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:entity {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name, e.g. Recaudo} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create an entity value object (fromRow/toArray) in a feature folder';

    protected function stub(): string
    {
        return 'entity';
    }
}
