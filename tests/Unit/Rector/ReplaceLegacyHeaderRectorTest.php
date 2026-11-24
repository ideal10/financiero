<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class ReplaceLegacyHeaderRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_replaces_the_legacy_header_with_the_new_layout(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/ReplaceLegacyHeader');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/ReplaceLegacyHeader/config.php';
    }
}
