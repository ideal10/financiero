<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Rename\Git;
use App\Console\Rename\ModuleMove;
use App\Console\Rename\RenameMap;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * One step of moving a domain from app/ to modules/ (ADR 0001), each a
 * commit of its own: first the folder step (git mv, new namespace), then
 * with --names the glossary names. Leaves the result staged; check it with
 * modules:verify before committing.
 */
final class ModulesMoveCommand extends Command
{
    protected $signature = 'modules:move {module : Target module (Contabilidad) or old domain (Accounting)} {--feature=* : Only these feature folders of the module (. for its root)} {--names : The name step (after the folder step is committed)}';

    protected $description = 'Move a module\'s classes and tests to modules/ (or rename them with --names) and rewrite every reference';

    public function handle(): int
    {
        $root = (string) $this->laravel->make('path.base');
        try {
            $step = RenameMap::fromGlossary($root)->step((string) $this->argument('module'), (array) $this->option('feature'), (bool) $this->option('names'));
            $result = (new ModuleMove($root, new Git($root)))->run($step);
        } catch (RuntimeException|\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Moved {$result['moved']} files; rewrote ".count($result['rewritten']).' others:');
        foreach ($result['rewritten'] as $file) {
            $this->line("  {$file}");
        }
        $this->comment('Staged. Next: php artisan modules:verify '.$this->argument('module').($this->option('names') ? ' --names' : '').', then commit.');

        return self::SUCCESS;
    }
}
