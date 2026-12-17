<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Rename\Git;
use App\Console\Rename\MoveVerifier;
use App\Console\Rename\ReferenceCheck;
use App\Console\Rename\RenameMap;
use Illuminate\Console\Command;

/**
 * Proves a modules:move step changed only names (see MoveVerifier), and that
 * no first-party class name in the repository points at a missing file.
 */
final class ModulesVerifyCommand extends Command
{
    protected $signature = 'modules:verify {module : Target module (Contabilidad) or old domain (Accounting)} {--feature=* : Only these feature folders of the module (. for its root)} {--names : Verify the name step} {--base=HEAD : Revision before the step (HEAD~1 once it is committed)}';

    protected $description = 'Check that a module move step changed nothing but names and left no dangling class reference';

    public function handle(): int
    {
        $root = (string) $this->laravel->make('path.base');
        $git = new Git($root);
        try {
            $step = RenameMap::fromGlossary($root)->step((string) $this->argument('module'), (array) $this->option('feature'), (bool) $this->option('names'));
        } catch (\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $problems = (new MoveVerifier($root, $git))->verify($step, (string) $this->option('base'));
        $dangling = (new ReferenceCheck($root, $git))->dangling();
        foreach ($problems as $problem) {
            $this->error($problem);
        }
        foreach ($dangling as $reference) {
            $this->error("Points at no file: {$reference}");
        }
        if ($problems !== [] || $dangling !== []) {
            return self::FAILURE;
        }
        $this->info(count($step->fileMap()).' files moved, only names changed, no dangling class reference.');

        return self::SUCCESS;
    }
}
