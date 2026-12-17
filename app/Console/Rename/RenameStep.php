<?php

declare(strict_types=1);

namespace App\Console\Rename;

/**
 * One commit of a module move: its classes and what changes.
 *
 * - FOLDER: each file moves to its new folder and takes the new namespace;
 *   short names stay. Feature folders (not module roots: `App\Accounting`
 *   alone still names "the old domain" in the docs) are renamed in text too.
 * - NAMES: each class takes its glossary name, in the folder it already has.
 */
final readonly class RenameStep
{
    public const string FOLDER = 'folder';

    public const string NAMES = 'names';

    /**
     * @param  list<MovedClass>  $classes
     * @param  array<string, string>  $featureFolders  old feature folder under app/ => new under modules/, module roots excluded
     */
    public function __construct(
        public string $name,
        public array $classes,
        public array $featureFolders = [],
    ) {
    }

    public function isNames(): bool
    {
        return $this->name === self::NAMES;
    }

    public function from(MovedClass $class): string
    {
        return $class->at($this->isNames() ? 'moved' : 'old');
    }

    public function to(MovedClass $class): string
    {
        return $class->at($this->isNames() ? 'new' : 'moved');
    }

    /**
     * FQCN before => after, for the classes whose FQCN changes.
     *
     * @return array<string, string>
     */
    public function classMap(): array
    {
        $map = [];
        foreach ($this->classes as $class) {
            if ($this->from($class) !== $this->to($class)) {
                $map[$this->from($class)] = $this->to($class);
            }
        }

        return $map;
    }

    /**
     * Project-relative file before => after.
     *
     * @return array<string, string>
     */
    public function fileMap(): array
    {
        $files = [];
        foreach ($this->classMap() as $from => $to) {
            $files[MovedClass::fileOf($from)] = MovedClass::fileOf($to);
        }

        return $files;
    }

    /**
     * Literal text => replacement, for mentions outside the PHP code: FQCNs
     * (also with doubled backslashes, as in PHP strings and JSON), file paths
     * with and without `.php`, and in the folder step the feature namespaces
     * and folders.
     *
     * @return array<string, string>
     */
    public function textReplacements(): array
    {
        $replacements = [];
        foreach ($this->classMap() as $from => $to) {
            $replacements[$from] = $to;
            $replacements[str_replace('\\', '\\\\', $from)] = str_replace('\\', '\\\\', $to);
            $fromFile = MovedClass::fileOf($from);
            $toFile = MovedClass::fileOf($to);
            $replacements[$fromFile] = $toFile;
            $replacements[substr($fromFile, 0, -4)] = substr($toFile, 0, -4);
        }
        if (! $this->isNames()) {
            foreach ($this->featureFolders as $old => $new) {
                $namespaces = [
                    'App\\'.str_replace('/', '\\', $old) => 'Modules\\'.str_replace('/', '\\', $new),
                    'Tests\\Unit\\'.str_replace('/', '\\', $old) => 'Tests\\Unit\\Modules\\'.str_replace('/', '\\', $new),
                ];
                foreach ($namespaces as $from => $to) {
                    $replacements[$from] = $to;
                    $replacements[str_replace('\\', '\\\\', $from)] = str_replace('\\', '\\\\', $to);
                }
                $replacements["app/{$old}"] = "modules/{$new}";
                $replacements["tests/Unit/{$old}"] = "tests/Unit/Modules/{$new}";
            }
        }

        return $replacements;
    }

    /**
     * Strings a file must contain to need rewriting (besides the moved files
     * themselves): the namespaces the classes leave, in both spellings.
     *
     * @return list<string>
     */
    public function needles(): array
    {
        $needles = [];
        foreach (array_keys($this->classMap()) as $from) {
            $namespace = MovedClass::namespaceOf($from);
            $needles[$namespace] = true;
            $needles[str_replace('\\', '\\\\', $namespace)] = true;
            $needles[dirname(MovedClass::fileOf($from))] = true;
        }

        return array_keys($needles);
    }

    /**
     * Short name before => after, for the classes the name step renames.
     *
     * @return array<string, string>
     */
    public function shortNameMap(): array
    {
        $map = [];
        foreach ($this->classMap() as $from => $to) {
            if (MovedClass::shortName($from) !== MovedClass::shortName($to)) {
                $map[MovedClass::shortName($from)] = MovedClass::shortName($to);
            }
        }

        return $map;
    }
}
