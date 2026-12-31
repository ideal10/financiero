<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Keeps new code from reaching tenant files without App\Storage: counts, per
 * file, the lines that name a tenant data folder (or a tenant logo or
 * signature) without going through Storage:: or the storageUrl() JS helper,
 * and compares them with the committed baseline. A file may only go down.
 *
 * A line that only builds a logical path handed to Storage elsewhere (such
 * as `$rutaad = "informacion/temp/us$id/";`) is marked with an
 * `@storage-path` comment, which exempts it:
 *
 *     $rutaad = "informacion/temp/us$id/"; // @storage-path
 *
 * After moving call sites onto Storage, shrink the baseline with:
 *
 *     UPDATE_STORAGE_BASELINE=1 vendor/bin/phpunit --filter LegacyStoragePathsTest
 */
final class LegacyStoragePathsTest extends TestCase
{
    private const string BASELINE = __DIR__.'/../../fixtures/legacy-storage-paths.baseline';

    /** A path into a tenant data folder, or a tenant logo/signature file (not the shipped assets/img/modulo_<name>.png icons). */
    private const string PATTERN = '~(^|["\'`/.])(informacion|archivos|files|anexos|backups|logs|fotos|formatos|plantillas|archivosfacsp)/'
        .'|assets/(files|img/(perfil_|modulo_(?![a-z_]+\.png)|tinymce|logos|firmas))|almacen/archivos|imagenes/(escudo|eng|firma|logo)~';

    /**
     * Lines that already go through the storage layer (Storage::,
     * Branding::, storageUrl() in JS) or are marked as a logical path
     * handed to it.
     */
    private const string MIGRATED = '~Storage::|Branding::|storageUrl\(|@storage-path\b~';

    /** Third-party code, tests, the storage layer itself and `.claude` (worktrees of other branches). */
    private const array EXCLUDED_DIRECTORIES = [
        '.git', '.claude', 'vendor', 'node_modules', 'tcpdf', 'tcpdf2', 'jpgraph-4.3.5', 'bootstrap', 'JQuery', 'ajax', 'barras',
        'tests', 'app', 'storage', 'informacion', 'archivos', 'files', 'logs', 'backups',
    ];

    private const array EXTENSIONS = ['php', 'inc', 'js', 'vue'];

    public function test_no_file_reaches_tenant_files_more_than_the_baseline_allows(): void
    {
        $current = self::scan();

        if (getenv('UPDATE_STORAGE_BASELINE')) {
            self::writeBaseline($current);
            $this->markTestSkipped('Baseline rewritten: '.array_sum($current).' lines in '.count($current).' files.');
        }

        $baseline = self::readBaseline();
        $regressions = [];

        foreach ($current as $file => $count) {
            if ($count > ($baseline[$file] ?? 0)) {
                $regressions[] = sprintf('%s: %d raw tenant-file references (baseline %d)', $file, $count, $baseline[$file] ?? 0);
            }
        }

        $this->assertSame([], $regressions, "Reach tenant files through App\\Storage (Storage::uploads()/assets()/private(), ->url(), storageUrl() in JS).\n".implode("\n", $regressions));
    }

    /**
     * @return array<string, int> relative file path => offending lines
     */
    private static function scan(): array
    {
        $root = dirname(__DIR__, 3);
        $directories = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
            fn (SplFileInfo $file, string $path, RecursiveDirectoryIterator $iterator): bool => ! ($iterator->hasChildren() && in_array($file->getFilename(), self::EXCLUDED_DIRECTORIES, true)),
        );

        $counts = [];

        foreach (new RecursiveIteratorIterator($directories) as $file) {
            if (! in_array(strtolower($file->getExtension()), self::EXTENSIONS, true) || str_contains($file->getPathname(), '/node_modules/')) {
                continue;
            }

            $count = 0;
            foreach (file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (preg_match(self::PATTERN, $line) && ! preg_match(self::MIGRATED, $line)) {
                    $count++;
                }
            }

            if ($count > 0) {
                $counts[substr($file->getPathname(), strlen($root) + 1)] = $count;
            }
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    private static function readBaseline(): array
    {
        $baseline = [];

        foreach (file(self::BASELINE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            [$count, $file] = explode("\t", $line, 2);
            $baseline[$file] = (int) $count;
        }

        return $baseline;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private static function writeBaseline(array $counts): void
    {
        $lines = array_map(fn (string $file, int $count): string => "{$count}\t{$file}", array_keys($counts), $counts);

        file_put_contents(self::BASELINE, $lines === [] ? '' : implode("\n", $lines)."\n");
    }
}
