<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardSessionStartRector;

/**
 * Starts the session only when none is active yet, so the pages that call
 * session_start() after including comun.inc stop emitting an E_NOTICE.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/guard-session-start.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([GuardSessionStartRector::class]);
