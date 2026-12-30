<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\InventarioMigrarCommand;
use App\Console\Commands\MakeControllerCommand;
use App\Console\Commands\MakeModelCommand;
use App\Console\Commands\MakeEntityCommand;
use App\Console\Commands\MakeExceptionCommand;
use App\Console\Commands\MakeFeatureCommand;
use App\Console\Commands\MakeFiltersCommand;
use App\Console\Commands\MakeRecorderCommand;
use App\Console\Commands\MakeReportCommand;
use App\Console\Commands\MakeRepositoryCommand;
use App\Console\Commands\ModulesMapCommand;
use App\Console\Commands\ModulesMoveCommand;
use App\Console\Commands\ModulesVerifyCommand;
use App\Foundation\Application;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Events\Dispatcher;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Builds the `artisan` application: the service container
 * (App\Foundation\Application, without booting the HTTP providers), an event
 * dispatcher and the commands below. Commands get the project root from the
 * container (`path.base`).
 */
final class Kernel
{
    /**
     * @var list<class-string<\Illuminate\Console\Command>>
     */
    public const array COMMANDS = [
        MakeFeatureCommand::class,
        MakeEntityCommand::class,
        MakeFiltersCommand::class,
        MakeRepositoryCommand::class,
        MakeRecorderCommand::class,
        MakeReportCommand::class,
        MakeExceptionCommand::class,
        MakeControllerCommand::class,
        MakeModelCommand::class,
        ModulesMapCommand::class,
        ModulesMoveCommand::class,
        ModulesVerifyCommand::class,
        InventarioMigrarCommand::class,
    ];

    public function __construct(private readonly string $basePath)
    {
    }

    public function application(): ConsoleApplication
    {
        $container = new Application($this->basePath);

        $application = new ConsoleApplication($container, new Dispatcher($container), 'dev');
        $application->setName('financiero');
        $application->resolveCommands(self::COMMANDS);

        return $application;
    }

    /**
     * Runs the command in $input and returns its exit code.
     */
    public function handle(InputInterface $input, OutputInterface $output): int
    {
        return $this->application()->run($input, $output);
    }
}
