<?php

declare(strict_types=1);

namespace Tests\Unit\Rector;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class LegacyInterfaceConfigTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test_the_rules_compose_on_a_legacy_page(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__.'/Fixture/LegacyInterface');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__.'/../../../app/Console/Rector/config/legacy-interface.php';
    }
}
