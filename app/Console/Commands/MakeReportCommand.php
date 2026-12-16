<?php

declare(strict_types=1);

namespace App\Console\Commands;

/**
 * Create a report (query plus row shaping) in a feature folder
 */
final class MakeReportCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:report {module : Business module, e.g. Tesoreria} {feature : Feature folder, e.g. RecaudoPorClasificar} {name : Business name, e.g. Recaudo} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create a report (query plus row shaping) in a feature folder';

    protected function stub(): string
    {
        return 'report';
    }

    protected function suffix(): string
    {
        return 'Report';
    }
}
