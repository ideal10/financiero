<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardDateFormatArgumentRector;

/**
 * See GuardDateFormatArgumentRector.
 *
 * Run: vendor/bin/rector process --config=tools/rector/guard-date-format-arguments.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([GuardDateFormatArgumentRector::class]);
