<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Rename\Glossary;
use App\Console\Rename\RenameMap;
use Illuminate\Console\Command;

/**
 * Shows the names of the module move (ADR 0001): each class and test, where
 * it lands after the folder step and after the name step.
 */
final class ModulesMapCommand extends Command
{
    protected $signature = 'modules:map {module? : Target module (Contabilidad) or old domain (Accounting); all when omitted} {--feature=* : Only these feature folders of the module (. for its root)} {--tests : Include the tests} {--json : Print JSON}';

    protected $description = 'Show the old, moved and new name of each class of the module move';

    public function handle(): int
    {
        $map = RenameMap::fromGlossary((string) $this->laravel->make('path.base'));
        $module = $this->argument('module');
        if ($module !== null) {
            $module = Glossary::MODULES[$module] ?? $module;
            if (! in_array($module, Glossary::MODULES, true)) {
                $this->error("Unknown module {$module}: one of ".implode(', ', Glossary::MODULES).'.');

                return self::FAILURE;
            }
        }
        $classes = $module === null ? $map->all() : $map->forModule($module, (array) $this->option('feature'));
        if (! $this->option('tests')) {
            $classes = array_values(array_filter($classes, fn ($class): bool => ! $class->isTest));
        }

        $rows = array_map(fn ($class): array => ['old' => $class->old, 'moved' => $class->moved, 'new' => $class->new], $classes);
        if ($this->option('json')) {
            $this->line((string) json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }
        $this->table(['Old', 'After the folder step', 'After the name step'], $rows);
        $this->info(count($rows).' classes.');

        return self::SUCCESS;
    }
}
