<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class GuardSessionStartRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_starts_the_session_only_when_none_is_active(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/GuardSessionStart');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/GuardSessionStart/config.php';
    }
}
