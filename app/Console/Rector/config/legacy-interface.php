<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\LegacyInterface\LinkInterfaceStylesheetRector;
use App\Console\Rector\LegacyInterface\ReplaceLegacyHeaderRector;
use App\Console\Rector\LegacyInterface\RestyleLegacyToolbarRector;

/**
 * Moves legacy pages to the new interface of Vistas/Templates/headerAdmin.php:
 * the layout written into each page with the module sidebar, header and menu
 * option search included from Vistas/Templates/legacy*.php, the toolbar
 * card, and css/style.css for the interface classes.
 *
 * The rules rewrite inline HTML through the original tokens (see
 * AbstractInlineHtmlRector), so run them on their own, never together with
 * rules that change PHP code.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/legacy-interface.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php'])
    ->withParallel(900, 8, 10)
    ->withRules([
        ReplaceLegacyHeaderRector::class,
        RestyleLegacyToolbarRector::class,
        LinkInterfaceStylesheetRector::class,
    ]);
