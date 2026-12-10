<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class DropUnboundQueryValuesRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_drops_values_from_queries_without_placeholders(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/DropUnboundQueryValues');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/DropUnboundQueryValues/config.php';
    }
}
