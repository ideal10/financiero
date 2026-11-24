<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class LinkInterfaceStylesheetRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_it_links_the_interface_stylesheet_after_the_legacy_ones(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/LinkInterfaceStylesheet');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/Fixture/LinkInterfaceStylesheet/config.php';
    }
}
