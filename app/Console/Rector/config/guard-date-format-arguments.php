<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardDateFormatArgumentRector;

/**
 * See GuardDateFormatArgumentRector.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/guard-date-format-arguments.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([GuardDateFormatArgumentRector::class]);
