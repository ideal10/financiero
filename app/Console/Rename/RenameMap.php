<?php

declare(strict_types=1);

namespace App\Console\Rename;

/**
 * The glossary turned into the two steps of a module move (ADR 0001):
 *
 * - the folder step: `git mv` to `modules/<Modulo>/<Funcionalidad>/` and the
 *   new namespace, short names unchanged;
 * - the name step: each class takes its glossary name.
 *
 * Tests come along: `tests/Unit/<Domain>/<Feature>/` moves to
 * `tests/Unit/Modules/<Modulo>/<Funcionalidad>/`, `<Class>Test` follows its
 * class (also out of the folder, as `Signatory` to `App\Pdf`) and takes its
 * new name, helper files keep theirs.
 */
final class RenameMap
{
    /** The PSR-4 roots the files live under. */
    public const array PSR4 = [
        'App\\' => 'app/',
        'Modules\\' => 'modules/',
        'Tests\\' => 'tests/',
    ];

    /**
     * @param  list<MovedClass>  $classes
     */
    private function __construct(private readonly array $classes)
    {
    }

    /**
     * The map of the glossary over the test files found under $basePath.
     */
    public static function fromGlossary(string $basePath): self
    {
        $classes = [];
        $byOldFolderAndName = [];
        foreach (Glossary::CLASSES as $old => $new) {
            $oldFolder = self::folderOf($old, 'App\\');
            $moved = MovedClass::namespaceOf($new).'\\'.MovedClass::shortName($old);
            [$module, $feature] = self::moduleAndFeature($oldFolder);
            $class = new MovedClass($old, $moved, $new, $module, $feature, false);
            $classes[] = $class;
            $byOldFolderAndName[$oldFolder.'/'.MovedClass::shortName($old)] = $class;
        }

        foreach (Glossary::FEATURES as $oldFolder => $newFolder) {
            [$module, $feature] = self::moduleAndFeature($oldFolder);
            $oldNamespace = 'Tests\\Unit\\'.str_replace('/', '\\', $oldFolder);
            foreach (self::testNames($basePath, $oldFolder, $newFolder, $byOldFolderAndName) as $name) {
                $old = "{$oldNamespace}\\{$name}";
                $subject = str_ends_with($name, 'Test') ? ($byOldFolderAndName[$oldFolder.'/'.substr($name, 0, -4)] ?? null) : null;
                if ($subject !== null) {
                    $namespace = 'Tests\\Unit\\'.self::withoutAppPrefix(MovedClass::namespaceOf($subject->new));
                    $classes[] = new MovedClass($old, "{$namespace}\\{$name}", $namespace.'\\'.MovedClass::shortName($subject->new).'Test', $module, $feature, true);

                    continue;
                }
                $namespace = 'Tests\\Unit\\Modules\\'.str_replace('/', '\\', $newFolder);
                $classes[] = new MovedClass($old, "{$namespace}\\{$name}", "{$namespace}\\{$name}", $module, $feature, true);
            }
        }

        usort($classes, fn (MovedClass $a, MovedClass $b): int => [$a->isTest, $a->old] <=> [$b->isTest, $b->old]);

        return new self($classes);
    }

    /**
     * @return list<MovedClass>
     */
    public function all(): array
    {
        return $this->classes;
    }

    /**
     * The classes of a target module, optionally only some of its feature
     * folders ('' or '.' for the module root).
     *
     * @param  list<string>  $features
     * @return list<MovedClass>
     */
    public function forModule(string $module, array $features = []): array
    {
        $features = array_map(fn (string $feature): string => $feature === '.' ? '' : trim($feature, '/'), $features);

        return array_values(array_filter(
            $this->classes,
            fn (MovedClass $class): bool => $class->module === $module && ($features === [] || in_array($class->feature, $features, true)),
        ));
    }

    /**
     * The folder step ('folder') or the name step ('names') of a module, or
     * of some of its feature folders.
     *
     * @param  list<string>  $features
     */
    public function step(string $module, array $features = [], bool $names = false): RenameStep
    {
        $module = Glossary::MODULES[$module] ?? $module;
        if (! in_array($module, Glossary::MODULES, true)) {
            throw new \InvalidArgumentException("Unknown module {$module}: one of ".implode(', ', Glossary::MODULES).'.');
        }
        $classes = $this->forModule($module, $features);
        if ($classes === []) {
            throw new \InvalidArgumentException("No classes in {$module} for the feature folders given.");
        }
        $folders = [];
        foreach (Glossary::FEATURES as $old => $new) {
            $feature = explode('/', $new, 2)[1] ?? '';
            if ($feature !== '' && explode('/', $new)[0] === $module && ($features === [] || in_array($feature, array_map(fn (string $f): string => trim($f, '/'), $features), true))) {
                $folders[$old] = $new;
            }
        }

        return new RenameStep($names ? RenameStep::NAMES : RenameStep::FOLDER, $classes, $folders);
    }

    /**
     * The old short names of the tests of a feature folder, wherever the move
     * left them: in the old folder, or (moved or renamed) in the new one; a
     * class's test that left the module (`SignatoryTest` to tests/Unit/Pdf)
     * is looked for next to its new namespace.
     *
     * @param  array<string, MovedClass>  $byOldFolderAndName
     * @return list<string>
     */
    private static function testNames(string $basePath, string $oldFolder, string $newFolder, array $byOldFolderAndName): array
    {
        $names = [];
        foreach ((array) glob("{$basePath}/tests/Unit/{$oldFolder}/*.php") as $file) {
            $names[basename((string) $file, '.php')] = true;
        }
        $classes = array_filter($byOldFolderAndName, fn (string $key): bool => dirname($key) === $oldFolder, ARRAY_FILTER_USE_KEY);
        $folders = ["tests/Unit/Modules/{$newFolder}" => true];
        foreach ($classes as $class) {
            $folders[MovedClass::fileOf('Tests\\Unit\\'.self::withoutAppPrefix(MovedClass::namespaceOf($class->new)).'\\X')] = true;
        }
        foreach (array_keys($folders) as $folder) {
            $folder = str_ends_with($folder, '/X.php') ? substr($folder, 0, -6) : $folder;
            $isModuleFolder = $folder === "tests/Unit/Modules/{$newFolder}";
            foreach ((array) glob("{$basePath}/{$folder}/*.php") as $file) {
                $name = basename((string) $file, '.php');
                $old = null;
                foreach ($classes as $class) {
                    if (in_array($name, [MovedClass::shortName($class->moved).'Test', MovedClass::shortName($class->new).'Test'], true)
                        && MovedClass::namespaceOf($class->new) === ($isModuleFolder ? 'Modules\\'.str_replace('/', '\\', $newFolder) : MovedClass::namespaceOf($class->new))) {
                        $old = MovedClass::shortName($class->old).'Test';
                    }
                }
                if ($old !== null || $isModuleFolder) {
                    $names[$old ?? $name] = true;
                }
            }
        }
        $names = array_keys($names);
        sort($names);

        return $names;
    }

    /**
     * @return array{string, string} module and feature folder ('' for the root)
     */
    private static function moduleAndFeature(string $oldFolder): array
    {
        $target = Glossary::FEATURES[$oldFolder] ?? throw new \UnexpectedValueException("No feature folder for {$oldFolder}.");
        $parts = explode('/', $target, 2);

        return [$parts[0], $parts[1] ?? ''];
    }

    private static function folderOf(string $fqcn, string $prefix): string
    {
        return str_replace('\\', '/', substr(MovedClass::namespaceOf($fqcn), strlen($prefix)));
    }

    private static function withoutAppPrefix(string $namespace): string
    {
        return str_starts_with($namespace, 'App\\') ? substr($namespace, 4) : $namespace;
    }
}
