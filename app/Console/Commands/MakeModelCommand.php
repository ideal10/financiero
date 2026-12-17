<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Support\Str;

/**
 * An Eloquent model over a legacy table, in the feature folder (ADR 0001):
 * for simple CRUD and route model binding. Vouchers are never written through
 * Eloquent (Modules\Contabilidad\Comprobante\ComprobanteStore only).
 */
final class MakeModelCommand extends MakeModuleClassCommand
{
    protected $signature = 'make:model {module : Business module, e.g. Almacen} {feature : Feature folder, e.g. Bodegas} {name : Business name, e.g. Bodega} {--table= : Legacy table, e.g. almbodegas (default: the snake-case name)} {--key=id : Primary key column} {--no-test : Do not create the test} {--force : Overwrite an existing file}';

    protected $description = 'Create an Eloquent model over a legacy table in a feature folder';

    protected function stub(): string
    {
        return 'model';
    }

    protected function replacements(string $entity): array
    {
        return [
            'table' => (string) ($this->option('table') ?: Str::snake($entity)),
            'key' => (string) $this->option('key'),
            'variable' => Str::camel($entity),
        ];
    }
}
