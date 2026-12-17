<?php

declare(strict_types=1);

namespace App\Console\Rename;

use RuntimeException;

/**
 * Carries out one step of a module move in the work tree: `git mv` of the
 * classes and their tests, then every tracked text file that mentions them
 * rewritten (PHP code through PhpRenamer, the rest and PHP comments and
 * strings through TextRewriter), and all of it staged. Every file is
 * rewritten in memory first, so a file that cannot be rewritten stops the
 * step before anything changes.
 */
final readonly class ModuleMove
{
    public function __construct(private string $root, private Git $git)
    {
    }

    /**
     * @return array{moved: int, rewritten: list<string>}
     */
    public function run(RenameStep $step): array
    {
        if (! $this->git->isClean()) {
            throw new RuntimeException('The work tree has changes: commit or stash them first.');
        }
        $files = $step->fileMap();
        foreach ($files as $from => $to) {
            if (! is_file("{$this->root}/{$from}")) {
                throw new RuntimeException("{$from} does not exist: is this step already done?");
            }
            if (file_exists("{$this->root}/{$to}")) {
                throw new RuntimeException("{$to} already exists.");
            }
        }

        $renamer = new PhpRenamer($step->classMap());
        $text = new TextRewriter($step->textReplacements());
        $declaredBy = [];
        foreach ($step->classMap() as $from => $to) {
            $declaredBy[MovedClass::fileOf($from)] = $from;
        }
        $needles = $step->needles();

        $contents = [];
        foreach (RepositoryFiles::text($this->git->files()) as $file) {
            $code = (string) file_get_contents("{$this->root}/{$file}");
            if (! isset($declaredBy[$file]) && ! self::mentionsAny($code, $needles)) {
                continue;
            }
            try {
                $rewritten = RepositoryFiles::isPhp($file) ? $renamer->rewrite($code, $declaredBy[$file] ?? null) : $code;
            } catch (RuntimeException $exception) {
                throw new RuntimeException("{$file}: {$exception->getMessage()}", 0, $exception);
            }
            $rewritten = $text->rewrite($rewritten);
            if ($rewritten !== $code || isset($files[$file])) {
                $contents[$files[$file] ?? $file] = $rewritten;
            }
        }

        foreach ($files as $from => $to) {
            if (! is_dir(dirname("{$this->root}/{$to}"))) {
                mkdir(dirname("{$this->root}/{$to}"), 0775, true);
            }
            $this->git->run(['mv', $from, $to]);
        }
        foreach ($contents as $file => $content) {
            file_put_contents("{$this->root}/{$file}", $content);
        }
        if ($contents !== []) {
            $this->git->run(['add', '--', ...array_keys($contents)]);
        }
        foreach (array_keys($files) as $from) {
            for ($folder = dirname("{$this->root}/{$from}"); $folder !== $this->root && is_dir($folder) && count((array) scandir($folder)) === 2; $folder = dirname($folder)) {
                rmdir($folder);
            }
        }

        $rewritten = array_values(array_diff(array_keys($contents), array_values($files)));
        sort($rewritten);

        return ['moved' => count($files), 'rewritten' => $rewritten];
    }

    /**
     * @param  list<string>  $needles
     */
    private static function mentionsAny(string $code, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($code, $needle)) {
                return true;
            }
        }

        return false;
    }
}
