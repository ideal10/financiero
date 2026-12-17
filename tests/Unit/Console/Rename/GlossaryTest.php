<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Rename\Glossary;
use App\Console\Rename\MovedClass;
use App\Console\Rename\RenameMap;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The glossary the module move is driven by: complete (each class is in one
 * of its places, before, between or after the two steps), unambiguous, valid
 * PSR-4, and "Spanish domain, English roles" (only the last word of a class
 * name is checked: `CatalogoCuentas` and `InconsistenciasDetalle` are screen
 * names, not translated roles).
 */
final class GlossaryTest extends TestCase
{
    /** English role words a class name ends with (docs/naming-and-language.md). */
    private const array ROLE_WORDS = [
        'Controller', 'Repository', 'Recorder', 'Store', 'Search', 'Filters', 'Report', 'Pdf', 'Spreadsheet', 'Csv',
        'Line', 'Row', 'Detail', 'Details', 'Catalog', 'Calculator', 'Status', 'Source', 'Entry', 'Annulment',
        'Service', 'Exception', 'Criteria', 'Key', 'Guard', 'Reader', 'Writer', 'Request', 'Response', 'Result',
        'Audit', 'Editor', 'Input', 'Export', 'Summary', 'Rules', 'Changes', 'Queries', 'Selection', 'Screen',
        'Format', 'Mode', 'Totals', 'Worksheet', 'Record', 'Reflector', 'Library', 'Directory', 'Layout', 'Grid',
        'Block', 'Time', 'Tables', 'Context',
    ];

    /** Role words in Spanish: a target must never end in one. */
    private const array TRANSLATED_ROLES = [
        'Controlador', 'Repositorio', 'Registrador', 'Almacenador', 'Busqueda', 'Filtros', 'Reporte', 'Informe',
        'Hoja', 'Linea', 'Fila', 'Catalogo', 'Calculadora', 'Servicio', 'Excepcion', 'Criterios', 'Lector',
        'Escritor', 'Solicitud', 'Respuesta', 'Resultado', 'Resumen', 'Reglas', 'Consultas', 'Pantalla', 'Totales',
    ];

    /**
     * Approved renames whose last English word is part of the noun, not a
     * role (glossary draft, point 8): a budget line is a `rubro`, a CDP
     * request is the legacy `solicitud de CDP` document.
     */
    private const array NOUN_NOT_ROLE = [
        'App\\Accounting\\PurchaseDestination\\BudgetLine',
        'App\\Accounting\\PurchaseDestination\\FiledLine',
        'App\\Budget\\Cdp\\CdpRequest',
    ];

    public function test_every_class_of_the_six_domains_is_mapped_and_nothing_else(): void
    {
        $root = dirname(__DIR__, 4);
        $left = [];
        foreach (array_keys(Glossary::MODULES) as $domain) {
            if (! is_dir("{$root}/app/{$domain}")) {
                continue;
            }
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/app/{$domain}", RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() === 'php') {
                    $left[] = 'App\\'.str_replace('/', '\\', substr($file->getPathname(), strlen("{$root}/app/"), -4));
                }
            }
        }
        $this->assertSame([], array_values(array_diff($left, array_keys(Glossary::CLASSES))), 'classes in app/ the glossary does not map');

        foreach (RenameMap::fromGlossary($root)->all() as $class) {
            if ($class->isTest) {
                continue;
            }
            $found = array_filter([$class->old, $class->moved, $class->new], fn (string $fqcn): bool => is_file($root.'/'.MovedClass::fileOf($fqcn)));
            $this->assertNotSame([], $found, "{$class->old} is in none of its places (old, moved, renamed)");
        }
    }

    public function test_targets_are_unique_by_fqcn_and_by_short_name(): void
    {
        $targets = array_values(Glossary::CLASSES);
        $shortNames = array_map(fn (string $fqcn): string => substr($fqcn, strrpos($fqcn, '\\') + 1), $targets);

        $this->assertSame($targets, array_values(array_unique($targets)));
        $this->assertSame([], array_values(array_diff_assoc($shortNames, array_unique($shortNames))));
    }

    public function test_each_class_lands_in_the_module_and_feature_folder_of_its_old_folder(): void
    {
        foreach (Glossary::CLASSES as $old => $new) {
            $oldFolder = str_replace('\\', '/', substr($old, strlen('App\\'), strrpos($old, '\\') - strlen('App\\')));
            $this->assertArrayHasKey($oldFolder, Glossary::FEATURES, $old);
            if ($new === 'App\\Pdf\\Signatory') {
                continue;
            }
            $this->assertSame('Modules\\'.str_replace('/', '\\', Glossary::FEATURES[$oldFolder]), substr($new, 0, strrpos($new, '\\')), $old);
        }
        foreach (Glossary::FEATURES as $old => $new) {
            $this->assertSame(Glossary::MODULES[explode('/', $old)[0]], explode('/', $new)[0], $old);
            $this->assertSame(substr_count($old, '/'), substr_count($new, '/'), "{$old}: the depth stays, so modules:verify can compare segment by segment");
        }
    }

    public function test_names_are_valid_psr4_segments_without_accents(): void
    {
        foreach (Glossary::CLASSES as $old => $new) {
            foreach (explode('\\', $new) as $segment) {
                $this->assertMatchesRegularExpression('/^[A-Z][A-Za-z0-9]*$/', $segment, $new);
            }
            $this->assertSame(substr_count($old, '\\'), substr_count($new, '\\'), $old);
        }
    }

    public function test_the_last_word_keeps_its_english_role(): void
    {
        foreach (Glossary::CLASSES as $old => $new) {
            $oldLast = self::lastWord($old);
            $newLast = self::lastWord($new);
            if (in_array($oldLast, self::ROLE_WORDS, true) && ! in_array($old, self::NOUN_NOT_ROLE, true)) {
                $this->assertSame($oldLast, $newLast, "{$old} -> {$new}");
            }
            $this->assertNotContains($newLast, self::TRANSLATED_ROLES, "{$old} -> {$new}");
        }
    }

    private static function lastWord(string $fqcn): string
    {
        preg_match_all('/[A-Z][a-z0-9]*/', substr($fqcn, strrpos($fqcn, '\\') + 1), $words);

        return (string) end($words[0]);
    }
}
