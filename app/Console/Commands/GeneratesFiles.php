<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Filesystem\Filesystem;

/**
 * File writing shared by the generator commands: stubs live in
 * `app/Console/stubs`, `{{ name }}` placeholders are replaced, nothing is
 * overwritten without `--force`.
 *
 * @mixin \Illuminate\Console\Command
 */
trait GeneratesFiles
{
    private const string NAME_PATTERN = '/^[A-Z][A-Za-z0-9]*$/';

    /**
     * Writes $stub to $relativePath (under the project root) and reports it.
     *
     * @param  array<string, string>  $replacements  placeholder name => value
     * @return bool false when the file exists and `--force` was not given
     */
    protected function writeFromStub(string $relativePath, string $stub, array $replacements): bool
    {
        $files = new Filesystem();
        $path = $this->basePath().'/'.$relativePath;

        if ($files->exists($path) && ! $this->option('force')) {
            $this->components->warn("Skipped {$relativePath}: it exists (use --force to overwrite).");

            return false;
        }

        $contents = $files->get(__DIR__.'/../stubs/'.$stub.'.stub');
        foreach ($replacements as $name => $value) {
            $contents = str_replace('{{ '.$name.' }}', $value, $contents);
        }

        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, $contents);
        $this->components->info("Created {$relativePath}");

        return true;
    }

    protected function basePath(): string
    {
        return (string) $this->laravel->make('path.base');
    }

    /**
     * Whether every name is PascalCase without accents or separators, as
     * modules, features and classes are named.
     */
    protected function validNames(string ...$names): bool
    {
        foreach ($names as $name) {
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                $this->components->error("'{$name}' is not a valid name: use PascalCase, letters and digits only, no accents.");

                return false;
            }
        }

        return true;
    }

    /**
     * $name with $suffix appended unless it already ends with it.
     */
    protected function withSuffix(string $name, string $suffix): string
    {
        return str_ends_with($name, $suffix) ? $name : $name.$suffix;
    }
}
