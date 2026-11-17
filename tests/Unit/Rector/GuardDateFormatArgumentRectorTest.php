<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class GuardDateFormatArgumentRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_guards_date_format_against_unparsed_dates(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/GuardDateFormatArgument');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/GuardDateFormatArgument/config.php';
    }
}
