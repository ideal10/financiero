<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Rename\ModuleMove;
use App\Console\Rename\MovedClass;
use App\Console\Rename\MoveVerifier;
use App\Console\Rename\ReferenceCheck;
use App\Console\Rename\RenameStep;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The folder and name steps on a throwaway repository: files moved with git,
 * every mention rewritten, the result verified; and what stops a step.
 */
final class ModuleMoveTest extends TestCase
{
    private TemporaryRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new TemporaryRepository();
        $this->repository->commit(TemporaryRepository::budgetDomain());
    }

    protected function tearDown(): void
    {
        $this->repository->delete();
    }

    public function test_the_folder_step_moves_rewrites_stages_and_verifies(): void
    {
        $result = (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::FOLDER));

        $this->assertSame(3, $result['moved']);
        $this->assertSame(['app/Pdf/DocumentPdf.php', 'docs/firmas.md', 'pagina.php'], $result['rewritten']);
        $this->assertFileDoesNotExist($this->repository->root.'/app/Budget/Signatory.php');
        $this->assertDirectoryDoesNotExist($this->repository->root.'/app/Budget');
        $this->assertSame(
            "<?php\n\nnamespace Modules\\Presupuesto;\n\nuse App\\Pdf\\Signatory;\n\n/** Reads a Signatory. */\nfinal class SignatoryRepository\n{\n    public function find(): Signatory\n    {\n        return new Signatory();\n    }\n}\n",
            $this->repository->read('modules/Presupuesto/SignatoryRepository.php'),
        );
        $this->assertSame("<?php\n\nnamespace App\\Pdf;\n\nfinal class Signatory\n{\n}\n", $this->repository->read('app/Pdf/Signatory.php'));
        $this->assertStringNotContainsString('use ', $this->repository->read('app/Pdf/DocumentPdf.php'));
        $this->assertStringContainsString('dirname(__DIR__, 4)', $this->repository->read('tests/Unit/Modules/Presupuesto/SignatoryRepositoryTest.php'));
        $this->assertSame("<?php\n\$repository = new Modules\\Presupuesto\\SignatoryRepository();\n", $this->repository->read('pagina.php'));
        $this->assertSame(
            "Signatures are read by `Modules\\Presupuesto\\SignatoryRepository` (modules/Presupuesto/SignatoryRepository.php).\n",
            $this->repository->read('docs/firmas.md'),
        );
        $this->assertSame('', trim($this->repository->git->run(['diff', '--name-only'])), 'everything is staged');

        $this->assertSame([], (new MoveVerifier($this->repository->root, $this->repository->git))->verify(self::step(RenameStep::FOLDER), 'HEAD'));
        $this->assertSame([], (new ReferenceCheck($this->repository->root, $this->repository->git))->dangling());
    }

    public function test_the_name_step_renames_after_the_folder_step(): void
    {
        (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::FOLDER));
        $this->repository->git->run(['commit', '-q', '-m', 'folder']);

        (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::NAMES));

        $this->assertStringContainsString('final class FirmanteRepository', $this->repository->read('modules/Presupuesto/FirmanteRepository.php'));
        $this->assertStringContainsString('use Modules\Presupuesto\FirmanteRepository;', $this->repository->read('tests/Unit/Modules/Presupuesto/FirmanteRepositoryTest.php'));
        $this->assertStringContainsString('final class FirmanteRepositoryTest', $this->repository->read('tests/Unit/Modules/Presupuesto/FirmanteRepositoryTest.php'));
        $this->assertSame([], (new MoveVerifier($this->repository->root, $this->repository->git))->verify(self::step(RenameStep::NAMES), 'HEAD'));
    }

    public function test_verify_reports_a_change_that_is_not_a_name_and_a_file_outside_the_step(): void
    {
        (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::FOLDER));
        $this->repository->write('pagina.php', $this->repository->read('pagina.php')."echo 1;\n");
        $this->repository->write('docs/firmas.md', "Rewritten by hand.\n");
        $this->repository->write('app/Pdf/Other.php', "<?php\n");
        $this->repository->git->run(['add', '-A']);

        $problems = (new MoveVerifier($this->repository->root, $this->repository->git))->verify(self::step(RenameStep::FOLDER), 'HEAD');

        $this->assertCount(3, $problems);
        $this->assertContains('pagina.php: line end expected "(end of file)", line 3 has "echo".', $problems);
        $this->assertContains('docs/firmas.md: changed beyond the names.', $problems);
        $this->assertContains('app/Pdf/Other.php: unexpected change (A).', $problems);
    }

    public function test_the_reference_check_finds_a_class_name_that_points_nowhere(): void
    {
        $this->repository->commit([
            'otra.php' => "<?php\nnew App\\Budget\\Missing();\nclass_exists('App\\\\Budget\\\\Gone');\nApp\\helper();\n",
            'tests/fixtures/Manual.php' => "<?php\n\nnamespace App\\Fixture;\n\nfinal class Manual\n{\n}\n",
            'usa-fixture.php' => "<?php\nnew App\\Fixture\\Manual();\n",
        ]);

        $this->assertSame(
            ['otra.php:2 App\Budget\Missing', 'otra.php:3 App\Budget\Gone'],
            (new ReferenceCheck($this->repository->root, $this->repository->git))->dangling(),
        );
    }

    public function test_a_dirty_work_tree_stops_the_step_before_anything_moves(): void
    {
        $this->repository->write('pagina.php', "<?php\n");

        try {
            (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::FOLDER));
            $this->fail('A dirty work tree should stop the step.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('work tree has changes', $exception->getMessage());
        }
        $this->assertFileExists($this->repository->root.'/app/Budget/Signatory.php');
    }

    public function test_a_step_already_done_or_a_taken_target_stops_it(): void
    {
        $this->repository->commit(['modules/Presupuesto/SignatoryRepository.php' => "<?php\n"]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('modules/Presupuesto/SignatoryRepository.php already exists.');
        (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::FOLDER));
    }

    public function test_a_file_that_cannot_be_rewritten_stops_the_step_before_anything_moves(): void
    {
        $this->repository->commit(['rota.php' => "<?php\nuse App\\Budget\\{Signatory, SignatoryRepository};\n"]);

        try {
            (new ModuleMove($this->repository->root, $this->repository->git))->run(self::step(RenameStep::FOLDER));
            $this->fail('A group use of a moved class should stop the step.');
        } catch (RuntimeException $exception) {
            $this->assertStringStartsWith('rota.php: ', $exception->getMessage());
        }
        $this->assertFileExists($this->repository->root.'/app/Budget/Signatory.php');
        $this->assertTrue($this->repository->git->isClean());
    }

    private static function step(string $name): RenameStep
    {
        return new RenameStep($name, [
            new MovedClass('App\Budget\Signatory', 'App\Pdf\Signatory', 'App\Pdf\Signatory', 'Presupuesto', '', false),
            new MovedClass('App\Budget\SignatoryRepository', 'Modules\Presupuesto\SignatoryRepository', 'Modules\Presupuesto\FirmanteRepository', 'Presupuesto', '', false),
            new MovedClass('Tests\Unit\Budget\SignatoryRepositoryTest', 'Tests\Unit\Modules\Presupuesto\SignatoryRepositoryTest', 'Tests\Unit\Modules\Presupuesto\FirmanteRepositoryTest', 'Presupuesto', '', true),
        ]);
    }
}
