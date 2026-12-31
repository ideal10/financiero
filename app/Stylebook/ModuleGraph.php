<?php

declare(strict_types=1);

namespace App\Stylebook;

/**
 * The scripts a screen imports, directly or through another one. The page
 * gives each one its version (importmap), so the browser keeps it until it
 * changes, and announces them (modulepreload), so the first time it asks for
 * all of them at once instead of finding each one inside the one before.
 */
final class ModuleGraph
{
    /** `import "x"`, `import … from "x"` and `export … from "x"` of a relative path; not import(), which loads later on purpose. */
    private const string IMPORTS = '~^\s*(?:import\s*|(?:import|export)\b[^;"\'`=()]*?\bfrom\s*)["\'](\.{1,2}/[^"\']+)["\']~m';

    /**
     * @param  string  $root  the folder of the application, without the last slash
     */
    public function __construct(private readonly string $root)
    {
    }

    /**
     * The imported files, without the script itself, in the order they are
     * found. One that is not there is left out: the browser reports it.
     *
     * @param  string  $script  its path from the root
     * @return list<string> paths from the root
     */
    public function importsOf(string $script): array
    {
        $script = self::normalize($script);
        $found = [$script => true];
        $pending = [$script];
        while (($current = array_shift($pending)) !== null) {
            foreach ($this->directImports($current) as $file) {
                if (! isset($found[$file])) {
                    $found[$file] = true;
                    $pending[] = $file;
                }
            }
        }
        unset($found[$script]);

        return array_keys($found);
    }

    /**
     * @return list<string>
     */
    private function directImports(string $script): array
    {
        $path = "{$this->root}/{$script}";
        if (! is_file($path)) {
            return [];
        }
        preg_match_all(self::IMPORTS, (string) file_get_contents($path), $matches);
        $files = array_map(static fn (string $import): string => self::normalize(dirname($script).'/'.$import), $matches[1]);

        return array_values(array_filter($files, fn (string $file): bool => is_file("{$this->root}/{$file}")));
    }

    /** Resolves "." and "..", as the browser does with the address. */
    private static function normalize(string $path): string
    {
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '' && $part !== '.') {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }
}
