<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardSessionStartRector;

/**
 * Starts the session only when none is active yet, so the pages that call
 * session_start() after including comun.inc stop emitting an E_NOTICE.
 *
 * Run: vendor/bin/rector process --config=tools/rector/guard-session-start.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([GuardSessionStartRector::class]);
