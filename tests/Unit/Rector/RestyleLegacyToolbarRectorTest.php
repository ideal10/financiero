<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class RestyleLegacyToolbarRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_restyles_the_legacy_button_bar_as_the_new_toolbar(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/RestyleLegacyToolbar');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/RestyleLegacyToolbar/config.php';
    }
}
