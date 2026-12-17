<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class InvertFailureResponseGuardRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_puts_the_failure_response_first(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/InvertFailureResponseGuard');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/InvertFailureResponseGuard/config.php';
    }
}
