<?php

declare(strict_types=1);

namespace App\Console\Rename;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * The few git calls the module move needs, run in the project root.
 */
final readonly class Git
{
    public function __construct(private string $root)
    {
    }

    /**
     * @param  list<string>  $arguments
     */
    public function run(array $arguments): string
    {
        $process = new Process(['git', ...$arguments], $this->root);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('git '.implode(' ', $arguments).': '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }

    /**
     * Tracked files, project-relative.
     *
     * @return list<string>
     */
    public function files(): array
    {
        return array_values(array_filter(explode("\0", $this->run(['ls-files', '-z']))));
    }

    public function isClean(): bool
    {
        return trim($this->run(['status', '--porcelain', '--untracked-files=no'])) === '';
    }

    /**
     * The file at a revision, or null when it is not there.
     */
    public function show(string $revision, string $file): ?string
    {
        $process = new Process(['git', 'show', "{$revision}:{$file}"], $this->root);
        $process->run();

        return $process->isSuccessful() ? $process->getOutput() : null;
    }

    /**
     * Files that differ between a revision and the work tree (staged or not):
     * path => status letter (A, M, D), renames split into D and A.
     *
     * @return array<string, string>
     */
    public function changes(string $revision): array
    {
        $fields = array_values(array_filter(explode("\0", $this->run(['diff', '--name-status', '--no-renames', '-z', $revision])), fn (string $field): bool => $field !== ''));
        $result = [];
        for ($i = 0; $i + 1 < count($fields); $i += 2) {
            $result[$fields[$i + 1]] = $fields[$i][0];
        }

        return $result;
    }
}
