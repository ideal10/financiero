<?php

declare(strict_types=1);

namespace App\Console;

use Illuminate\Container\Container as IlluminateContainer;

/**
 * illuminate/console expects the framework application it runs inside to
 * answer a few questions (here, whether the tests are running, which only
 * matters to the interactive prompts). There is no framework, so the bare
 * container answers them.
 */
final class Container extends IlluminateContainer
{
    public function runningUnitTests(): bool
    {
        return false;
    }
}
