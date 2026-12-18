<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteStore;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use ReflectionClass;
use RecursiveIteratorIterator;

/**
 * Only ComprobanteStore writes the voucher tables from the autoloaded code
 * (app/ and modules/) and the AMS endpoints, so every write gets the same rules (closed period,
 * balance, unique active number, complete lines).
 */
final class ComprobanteStoreIsTheOnlyWriterTest extends TestCase
{
    private const string WRITE = '/\b(INSERT\s+(IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE|DELETE\s+FROM)\s+`?comprobante_(cab|det)\b/i';

    public function test_no_other_file_in_app_modules_or_api_writes_the_voucher_tables(): void
    {
        $root = dirname(__DIR__, 5);
        $store = substr((string) (new ReflectionClass(ComprobanteStore::class))->getFileName(), strlen($root) + 1);
        $writers = [];
        foreach (['app', 'modules', 'api'] as $folder) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $path = substr($file->getPathname(), strlen($root) + 1);
                if ($path !== $store && preg_match(self::WRITE, (string) file_get_contents($file->getPathname())) === 1) {
                    $writers[] = $path;
                }
            }
        }

        $this->assertSame([], $writers, 'Write comprobante_cab / comprobante_det through Modules\Contabilidad\Comprobante\ComprobanteStore.');
    }
}
