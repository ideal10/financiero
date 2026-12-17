<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Kernel;
use PHPUnit\Framework\TestCase;

final class ModulesCommandsTest extends TestCase
{
    private TemporaryRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new TemporaryRepository();
    }

    protected function tearDown(): void
    {
        $this->repository->delete();
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{int, string}
     */
    private function artisan(string $command, array $parameters = []): array
    {
        $application = (new Kernel($this->repository->root))->application();
        $code = $application->call($command, $parameters);

        return [$code, $application->output()];
    }

    public function test_modules_map_lists_the_three_names_of_each_class(): void
    {
        [$code, $output] = $this->artisan('modules:map', ['module' => 'Contracting', '--feature' => ['.'], '--json' => true]);

        $this->assertSame(0, $code);
        $this->assertContains(
            ['old' => 'App\Contracting\ContractTemplate', 'moved' => 'Modules\Contratacion\ContractTemplate', 'new' => 'Modules\Contratacion\PlantillaContrato'],
            json_decode($output, true),
        );
    }

    public function test_modules_map_refuses_an_unknown_module(): void
    {
        [$code, $output] = $this->artisan('modules:map', ['module' => 'Nomina']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('Unknown module Nomina', $output);
    }

    public function test_modules_move_refuses_a_step_whose_files_are_not_there(): void
    {
        $this->repository->commit(['README.md' => "x\n"]);

        [$code, $output] = $this->artisan('modules:move', ['module' => 'Contratacion']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('does not exist: is this step already done?', $output);
    }

    public function test_modules_verify_fails_when_the_step_did_not_happen(): void
    {
        $this->repository->commit(['README.md' => "x\n"]);

        [$code, $output] = $this->artisan('modules:verify', ['module' => 'Contratacion']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('should have moved to modules/Contratacion/', $output);
    }
}
