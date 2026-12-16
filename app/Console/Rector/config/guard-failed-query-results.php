<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardFailedQueryResultRector;

/**
 * Guards the mysqli result functions the legacy pages call, so a failed
 * query returns what PHP 7 returned instead of a PHP 8 TypeError. Applied
 * one module at a time, with the paths passed on the command line. The MVC
 * code (Controladores, Modelos, Librerias, app, ams, api) was written for
 * PHP 8 and is not meant to be run through it.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/guard-failed-query-results.php serv-*.php
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([GuardFailedQueryResultRector::class]);
