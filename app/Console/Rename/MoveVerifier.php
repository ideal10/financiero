<?php

declare(strict_types=1);

namespace App\Console\Rename;

use RuntimeException;

/**
 * The mechanical proof that a module move step changed nothing but names
 * (modules:verify), between a base revision and the work tree:
 *
 * - every file that changed is a moved file of the step or a file that
 *   mentions one of its classes, and nothing else was added or deleted;
 * - a PHP file before the step, with the step's map applied to its class
 *   references, comments and strings, has the same tokens as after it
 *   (whitespace aside), and its imports are the same, plus imports of
 *   classes of the step, minus imports the step made point into the file's
 *   own namespace;
 * - any other text file is exactly the old text with the names replaced.
 */
final readonly class MoveVerifier
{
    public function __construct(private string $root, private Git $git)
    {
    }

    /**
     * @return list<string> problems, empty when the step only renamed
     */
    public function verify(RenameStep $step, string $base): array
    {
        $files = $step->fileMap();
        $movedTo = array_flip($files);
        $renamer = new PhpRenamer($step->classMap());
        $text = new TextRewriter($step->textReplacements());
        $declaredBy = [];
        foreach ($step->classMap() as $from => $to) {
            $declaredBy[MovedClass::fileOf($from)] = $from;
        }
        $targets = array_flip(array_values($step->classMap()));
        $problems = [];
        $changes = $this->git->changes($base);

        foreach ($files as $from => $to) {
            if (($changes[$from] ?? null) !== 'D' || ($changes[$to] ?? null) !== 'A') {
                $problems[] = "{$from} should have moved to {$to}.";
            }
        }

        foreach ($changes as $file => $status) {
            if ($status === 'D' && isset($files[$file])) {
                continue;
            }
            if ($status !== 'M' && ! ($status === 'A' && isset($movedTo[$file]))) {
                $problems[] = "{$file}: unexpected change ({$status}).";

                continue;
            }
            $oldPath = $movedTo[$file] ?? $file;
            $old = $this->git->show($base, $oldPath);
            $new = is_file("{$this->root}/{$file}") ? (string) file_get_contents("{$this->root}/{$file}") : null;
            if ($old === null || $new === null) {
                $problems[] = "{$file}: cannot be read at {$base} or in the work tree.";

                continue;
            }
            if (! RepositoryFiles::isPhp($file)) {
                if ($text->rewrite($old) !== $new) {
                    $problems[] = "{$file}: changed beyond the names.";
                }

                continue;
            }
            try {
                $before = $renamer->canonical($old, true, $declaredBy[$oldPath] ?? null, $text);
                $after = $renamer->canonical($new, false);
            } catch (RuntimeException $exception) {
                $problems[] = "{$file}: {$exception->getMessage()}";

                continue;
            }
            $difference = self::firstDifference($before['tokens'], $after['tokens']);
            if ($difference !== null) {
                $problems[] = "{$file}: {$difference}";
            }
            $missing = array_filter(
                array_diff($before['imports'], $after['imports']),
                fn (string $import): bool => str_contains($import, ' as ') || MovedClass::namespaceOf($import) !== $after['namespace'],
            );
            $added = array_filter(array_diff($after['imports'], $before['imports']), fn (string $import): bool => ! isset($targets[$import]));
            if ($missing !== [] || $added !== []) {
                $problems[] = "{$file}: imports changed (missing: ".implode(', ', $missing).'; added: '.implode(', ', $added).').';
            }
        }

        return $problems;
    }

    /**
     * @param  list<array{string, int}>  $before
     * @param  list<array{string, int}>  $after
     */
    private static function firstDifference(array $before, array $after): ?string
    {
        $count = max(count($before), count($after));
        for ($i = 0; $i < $count; $i++) {
            if (($before[$i][0] ?? null) !== ($after[$i][0] ?? null)) {
                return sprintf(
                    'line %s expected %s, line %s has %s.',
                    $before[$i][1] ?? 'end',
                    json_encode($before[$i][0] ?? '(end of file)'),
                    $after[$i][1] ?? 'end',
                    json_encode($after[$i][0] ?? '(end of file)'),
                );
            }
        }

        return null;
    }
}
