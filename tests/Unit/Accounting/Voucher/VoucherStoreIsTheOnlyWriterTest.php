<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\Voucher;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Only VoucherStore writes the voucher tables from the autoloaded code and
 * the AMS endpoints, so every write gets the same rules (closed period,
 * balance, unique active number, complete lines).
 */
final class VoucherStoreIsTheOnlyWriterTest extends TestCase
{
    private const string WRITE = '/\b(INSERT\s+(IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE|DELETE\s+FROM)\s+`?comprobante_(cab|det)\b/i';

    public function test_no_other_file_in_app_or_api_writes_the_voucher_tables(): void
    {
        $root = dirname(__DIR__, 4);
        $writers = [];
        foreach (['app', 'api'] as $folder) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $path = substr($file->getPathname(), strlen($root) + 1);
                if ($path !== 'app/Accounting/Voucher/VoucherStore.php' && preg_match(self::WRITE, (string) file_get_contents($file->getPathname())) === 1) {
                    $writers[] = $path;
                }
            }
        }

        $this->assertSame([], $writers, 'Write comprobante_cab / comprobante_det through App\Accounting\Voucher\VoucherStore.');
    }
}
