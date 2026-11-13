<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class GuardLegacyArrayArgumentRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_guards_array_functions_on_request_data(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/GuardLegacyArrayArgument');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/GuardLegacyArrayArgument/config.php';
    }
}
