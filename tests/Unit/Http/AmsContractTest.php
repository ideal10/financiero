<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\AmsContract;
use PHPUnit\Framework\TestCase;

/**
 * The example files of the AMS bridge contract are the ones both repositories
 * agreed on: AMS compares its copy with these.
 */
final class AmsContractTest extends TestCase
{
    private const string EXAMPLES = __DIR__.'/../../Fixtures/AmsBridge/v1';

    public function test_the_examples_are_the_files_of_the_manifest(): void
    {
        $manifest = $this->manifest();
        $files = array_values(array_diff(array_map('basename', glob(self::EXAMPLES.'/*.json') ?: []), ['manifest.json']));
        sort($files, SORT_STRING);

        $this->assertSame(array_keys($manifest['files']), $files);
        foreach ($manifest['files'] as $file => $digest) {
            $this->assertSame($digest, hash_file('sha256', self::EXAMPLES."/{$file}"), "{$file} changed.");
        }
    }

    public function test_the_digest_is_the_one_of_the_contract(): void
    {
        $manifest = $this->manifest();
        $lines = '';
        foreach ($manifest['files'] as $file => $digest) {
            $lines .= "{$digest}  {$file}\n";
        }

        $this->assertSame(AmsContract::VERSION, $manifest['contract']);
        $this->assertSame(AmsContract::EXAMPLES_DIGEST, $manifest['digest']);
        $this->assertSame(AmsContract::EXAMPLES_DIGEST, hash('sha256', $lines));
    }

    /**
     * @return array{contract: int, files: array<string, string>, digest: string}
     */
    private function manifest(): array
    {
        return json_decode((string) file_get_contents(self::EXAMPLES.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    }
}
