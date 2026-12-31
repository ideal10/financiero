<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\AmsContract;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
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

    public function test_the_content_hash_is_the_one_of_every_example(): void
    {
        $hashes = 0;
        foreach (glob(self::EXAMPLES.'/*.json') ?: [] as $path) {
            $example = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            if (isset($example['content_hash'])) {
                $this->assertSame($example['content_hash'], AmsContract::hash($example['request']), basename($path));
                $hashes++;
            }
        }
        $this->assertGreaterThan(0, $hashes);
    }

    public function test_the_content_is_the_same_whoever_sends_it_and_whatever_the_order_of_its_keys(): void
    {
        $hash = AmsContract::hash(['a' => ['c' => 'ñ/', 'b' => [2, 1]], 'user_document' => '1']);

        $this->assertSame($hash, AmsContract::hash(['a' => ['b' => [2, 1], 'c' => 'ñ/']]));
        $this->assertNotSame($hash, AmsContract::hash(['a' => ['b' => [1, 2], 'c' => 'ñ/']]));
    }

    public function test_an_amount_as_a_json_decimal_has_no_hash(): void
    {
        $this->expectException(InvalidPayloadException::class);

        AmsContract::hash(['lines' => [['amount' => 1.5]]]);
    }

    /**
     * @return array{contract: int, files: array<string, string>, digest: string}
     */
    private function manifest(): array
    {
        return json_decode((string) file_get_contents(self::EXAMPLES.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    }
}
