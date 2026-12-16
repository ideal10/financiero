<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\MakeControllerCommand;
use App\Console\Commands\MakeEntityCommand;
use App\Console\Commands\MakeExceptionCommand;
use App\Console\Commands\MakeFeatureCommand;
use App\Console\Commands\MakeFiltersCommand;
use App\Console\Commands\MakeRecorderCommand;
use App\Console\Commands\MakeReportCommand;
use App\Console\Commands\MakeRepositoryCommand;
use Illuminate\Console\Application;
use Illuminate\Events\Dispatcher;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Builds the `artisan` application: a bare container, an event dispatcher and
 * the commands below. There is no framework to boot, so commands get the
 * project root from the container (`path.base`) and read nothing else.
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
    ];

    public function __construct(private readonly string $basePath)
    {
    }

    public function application(): Application
    {
        $container = new Container();
        $container->instance('path.base', $this->basePath);

        $application = new Application($container, new Dispatcher($container), 'dev');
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
