<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\LegacyInterface\LinkInterfaceStylesheetRector;
use Tools\Rector\LegacyInterface\ReplaceLegacyHeaderRector;
use Tools\Rector\LegacyInterface\RestyleLegacyToolbarRector;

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
 * Run: vendor/bin/rector process --config=tools/rector/legacy-interface.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php'])
    ->withParallel(900, 8, 10)
    ->withRules([
        ReplaceLegacyHeaderRector::class,
        RestyleLegacyToolbarRector::class,
        LinkInterfaceStylesheetRector::class,
    ]);
