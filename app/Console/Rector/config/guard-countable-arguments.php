<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardCountableArgumentRector;

/**
 * See GuardCountableArgumentRector.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/guard-countable-arguments.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([GuardCountableArgumentRector::class]);
