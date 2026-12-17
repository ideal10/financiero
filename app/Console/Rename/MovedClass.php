<?php

declare(strict_types=1);

namespace App\Console\Rename;

/**
 * One class (or test) of the move, in its three states: where it is
 * (`old`), after the folder step (`moved`: new namespace, old short name) and
 * after the name step (`new`: the glossary name).
 */
final readonly class MovedClass
{
    /**
     * @param  string  $module  target module, e.g. Contabilidad
     * @param  string  $feature  target feature folder inside the module, '' for its root
     */
    public function __construct(
        public string $old,
        public string $moved,
        public string $new,
        public string $module,
        public string $feature,
        public bool $isTest,
    ) {
    }

    /**
     * The FQCN at a state: 'old', 'moved' or 'new'.
     */
    public function at(string $state): string
    {
        return match ($state) {
            'old' => $this->old,
            'moved' => $this->moved,
            'new' => $this->new,
        };
    }

    /**
     * The project-relative file of a FQCN under the PSR-4 roots.
     */
    public static function fileOf(string $fqcn): string
    {
        foreach (RenameMap::PSR4 as $prefix => $folder) {
            if (str_starts_with($fqcn, $prefix)) {
                return $folder.str_replace('\\', '/', substr($fqcn, strlen($prefix))).'.php';
            }
        }

        throw new \InvalidArgumentException("{$fqcn} is under no PSR-4 root.");
    }

    public static function shortName(string $fqcn): string
    {
        $separator = strrpos($fqcn, '\\');

        return $separator === false ? $fqcn : substr($fqcn, $separator + 1);
    }

    /**
     * The namespace of a class name, '' for a global one (`mysqli`).
     */
    public static function namespaceOf(string $fqcn): string
    {
        $separator = strrpos($fqcn, '\\');

        return $separator === false ? '' : substr($fqcn, 0, $separator);
    }
}
