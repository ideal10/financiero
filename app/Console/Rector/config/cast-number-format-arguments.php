<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\CastNumberFormatArgumentRector;

/**
 * Casts the number the legacy pages pass to number_format(), so an empty or
 * missing value formats as zero instead of a PHP 8 TypeError. Applied one
 * module at a time, with the paths passed on the command line. The MVC code
 * (Controladores, Modelos, Librerias, app, ams, api) was written for PHP 8
 * and is not meant to be run through it. --clear-cache keeps Rector from
 * skipping files it already processed with another rule.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/cast-number-format-arguments.php --clear-cache serv-*.php
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withParallel(900, 8, 10)
    ->withRules([CastNumberFormatArgumentRector::class]);
