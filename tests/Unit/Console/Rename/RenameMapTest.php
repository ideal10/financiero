<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Rename\MovedClass;
use App\Console\Rename\RenameMap;
use App\Console\Rename\RenameStep;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RenameMapTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/financiero-map-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->root);
    }

    /**
     * The same tests of Presupuesto's root, laid out as before the move,
     * after the folder step and after the name step.
     *
     * @return iterable<string, array{list<string>}>
     */
    public static function layouts(): iterable
    {
        yield 'before' => [['tests/Unit/Budget/SignatoryRepositoryTest.php', 'tests/Unit/Budget/SignatoryTest.php', 'tests/Unit/Budget/BudgetTables.php']];
        yield 'after the folder step' => [['tests/Unit/Modules/Presupuesto/SignatoryRepositoryTest.php', 'tests/Unit/Pdf/SignatoryTest.php', 'tests/Unit/Modules/Presupuesto/BudgetTables.php']];
        yield 'after the name step' => [['tests/Unit/Modules/Presupuesto/FirmanteRepositoryTest.php', 'tests/Unit/Pdf/SignatoryTest.php', 'tests/Unit/Modules/Presupuesto/BudgetTables.php']];
    }

    /**
     * @param  list<string>  $files
     */
    #[DataProvider('layouts')]
    public function test_tests_are_found_wherever_the_move_left_them(array $files): void
    {
        foreach ([...$files, 'tests/Unit/Pdf/PaletteTest.php'] as $file) {
            if (! is_dir(dirname("{$this->root}/{$file}"))) {
                mkdir(dirname("{$this->root}/{$file}"), 0777, true);
            }
            touch("{$this->root}/{$file}");
        }

        $tests = array_values(array_filter(
            RenameMap::fromGlossary($this->root)->forModule('Presupuesto', ['.']),
            fn (MovedClass $class): bool => $class->isTest,
        ));

        $this->assertSame([
            ['Tests\Unit\Budget\BudgetTables', 'Tests\Unit\Modules\Presupuesto\BudgetTables', 'Tests\Unit\Modules\Presupuesto\BudgetTables'],
            ['Tests\Unit\Budget\SignatoryRepositoryTest', 'Tests\Unit\Modules\Presupuesto\SignatoryRepositoryTest', 'Tests\Unit\Modules\Presupuesto\FirmanteRepositoryTest'],
            ['Tests\Unit\Budget\SignatoryTest', 'Tests\Unit\Pdf\SignatoryTest', 'Tests\Unit\Pdf\SignatoryTest'],
        ], array_map(fn (MovedClass $class): array => [$class->old, $class->moved, $class->new], $tests));
    }

    public function test_a_step_takes_the_module_by_its_new_or_old_name_and_some_feature_folders(): void
    {
        $map = RenameMap::fromGlossary($this->root);

        $folder = $map->step('Budget', ['Cdp']);
        $this->assertSame(RenameStep::FOLDER, $folder->name);
        $this->assertSame(['Budget/Cdp' => 'Presupuesto/Cdp'], $folder->featureFolders);
        $this->assertSame('Modules\Presupuesto\Cdp\CdpRequest', $folder->classMap()['App\Budget\Cdp\CdpRequest']);

        $names = $map->step('Presupuesto', ['Cdp'], names: true);
        $this->assertSame(['CdpRequest' => 'SolicitudCdp'], array_intersect_key($names->shortNameMap(), ['CdpRequest' => true]));
        $this->assertArrayNotHasKey('Modules\Presupuesto\Cdp\CdpPrintRequest', $names->classMap(), 'a name that does not change is not in the map');
    }

    public function test_an_unknown_module_or_feature_folder_is_refused(): void
    {
        $map = RenameMap::fromGlossary($this->root);

        try {
            $map->step('Nomina');
            $this->fail('An unknown module should be refused.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Unknown module Nomina', $exception->getMessage());
        }
        $this->expectException(InvalidArgumentException::class);
        $map->step('Presupuesto', ['Inexistente']);
    }

    public function test_the_text_replacements_of_the_folder_step_cover_feature_folders_but_not_the_module_root(): void
    {
        $replacements = RenameMap::fromGlossary($this->root)->step('Presupuesto')->textReplacements();

        $this->assertSame('Modules\Presupuesto\Cdp', $replacements['App\Budget\Cdp']);
        $this->assertSame('modules/Presupuesto/Cdp', $replacements['app/Budget/Cdp']);
        $this->assertSame('App\\\\Pdf\\\\Signatory', $replacements['App\\\\Budget\\\\Signatory']);
        $this->assertArrayNotHasKey('App\Budget', $replacements);
    }
}
