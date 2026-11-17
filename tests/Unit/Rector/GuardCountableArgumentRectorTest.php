<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class GuardCountableArgumentRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_guards_count_and_array_filter_against_non_arrays(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/GuardCountableArgument');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/GuardCountableArgument/config.php';
    }
}
