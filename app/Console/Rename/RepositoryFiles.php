<?php

declare(strict_types=1);

namespace App\Console\Rename;

/**
 * Which tracked files a module move reads and rewrites.
 */
final class RepositoryFiles
{
    /** Text files that can mention a class. */
    public const array TEXT_EXTENSIONS = ['php', 'inc', 'js', 'vue', 'ts', 'md', 'json', 'xml', 'dist', 'stub', 'yml', 'yaml', 'html', 'txt', 'neon'];

    /**
     * Never rewritten: the ADRs record decisions in the names of their day,
     * and the rename tooling holds the old names as data.
     */
    public const array EXCLUDED = ['docs/adr/', 'docs/es/adr/', 'app/Console/Rename/', 'tests/Unit/Console/Rename/'];

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    public static function text(array $files): array
    {
        return array_values(array_filter($files, function (string $file): bool {
            foreach (self::EXCLUDED as $excluded) {
                if (str_starts_with($file, $excluded)) {
                    return false;
                }
            }

            return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::TEXT_EXTENSIONS, true);
        }));
    }

    public static function isPhp(string $file): bool
    {
        return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['php', 'inc'], true);
    }
}
