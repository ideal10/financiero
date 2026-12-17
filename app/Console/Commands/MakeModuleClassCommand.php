<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * A class of one role inside `modules/<Modulo>/<Funcionalidad>/`, plus its
 * test in `tests/Unit/Modules/<Modulo>/<Funcionalidad>/`. Each role names its
 * class from the business name it is given (`Recaudo` → `RecaudoRepository`).
 */
abstract class MakeModuleClassCommand extends Command
{
    use GeneratesFiles;

    /** The stub of the class, without extension, in app/Console/stubs. */
    abstract protected function stub(): string;

    /** Added before the business name unless already there (e.g. `Invalid`). */
    protected function prefix(): string
    {
        return '';
    }

    /** Added after the business name unless already there (e.g. `Repository`). */
    protected function suffix(): string
    {
        return '';
    }

    /**
     * Placeholders of the role's own stub.
     *
     * @return array<string, string>
     */
    protected function replacements(string $entity): array
    {
        return [];
    }

    public function handle(): int
    {
        $module = (string) $this->argument('module');
        $feature = (string) $this->argument('feature');
        $entity = (string) $this->argument('name');

        if (! $this->validNames($module, $feature, $entity)) {
            return self::FAILURE;
        }

        $class = $this->withSuffix($this->withPrefix($entity, $this->prefix()), $this->suffix());
        $entity = $this->businessName($entity);
        $replacements = [
            'namespace' => "Modules\\{$module}\\{$feature}",
            'testNamespace' => "Tests\\Unit\\Modules\\{$module}\\{$feature}",
            'class' => $class,
            'entity' => $entity,
            ...$this->replacements($entity),
        ];

        $created = $this->writeFromStub("modules/{$module}/{$feature}/{$class}.php", $this->stub(), $replacements);
        if ($created && ! $this->option('no-test')) {
            $this->writeFromStub("tests/Unit/Modules/{$module}/{$feature}/{$class}Test.php", $this->stub().'.test', $replacements);
        }

        return self::SUCCESS;
    }

    /**
     * The business name inside a role name: `RecaudoRepository` and
     * `InvalidRecaudo` both give `Recaudo`.
     */
    private function businessName(string $name): string
    {
        if ($this->prefix() !== '' && str_starts_with($name, $this->prefix())) {
            $name = substr($name, strlen($this->prefix()));
        }
        if ($this->suffix() !== '' && str_ends_with($name, $this->suffix())) {
            $name = substr($name, 0, -strlen($this->suffix()));
        }

        return $name;
    }

    private function withPrefix(string $name, string $prefix): string
    {
        return str_starts_with($name, $prefix) ? $name : $prefix.$name;
    }
}
