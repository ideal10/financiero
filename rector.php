<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php73\Rector\ConstFetch\SensitiveConstantNameRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;

/**
 * Upgrades the legacy codebase to PHP 8.5 syntax and semantics.
 *
 * Successor of upstream/php82's rector.php (Rector 0.18, PHP 8.3 sets,
 * single-process). Paths are an allowlist of the tracked first-party
 * directories, so gitignored data and vendored libraries on disk (archivos/,
 * tcpdf2/, jpgraph-4.3.5/, ...) are never touched.
 *
 * Run: vendor/bin/rector process --dry-run
 */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/*.php',
        __DIR__.'/*.inc',
        __DIR__.'/Controladores',
        __DIR__.'/Controllers',
        __DIR__.'/Database',
        __DIR__.'/FunctionsAux',
        __DIR__.'/Helpers',
        __DIR__.'/Interfaces',
        __DIR__.'/Librerias',
        __DIR__.'/Modelos',
        __DIR__.'/Models',
        __DIR__.'/Rutas',
        __DIR__.'/Vistas',
        __DIR__.'/activos_fijos',
        __DIR__.'/almacen',
        __DIR__.'/ams',
        __DIR__.'/api',
        __DIR__.'/archivosfacsp',
        __DIR__.'/contabilidad_vue',
        __DIR__.'/contratacion',
        __DIR__.'/css',
        __DIR__.'/parametrizacion',
        __DIR__.'/peticionesjquery',
        __DIR__.'/planeacion',
        __DIR__.'/presupuesto_ccpet',
        __DIR__.'/prueba_interfaz',
        __DIR__.'/servicios_publicos',
        __DIR__.'/soporte_varios',
        __DIR__.'/tesoreria',
        __DIR__.'/tools',
        __DIR__.'/transporte',
        __DIR__.'/vue',
        __DIR__.'/ws',
    ])
    ->withSkip([
        __DIR__.'/rector.php',
        // Per-environment, gitignored credentials files.
        __DIR__.'/comun.inc',
        __DIR__.'/zxy.inc.php',
        __DIR__.'/zzz.php',
        '*/vendor/*',
        '*/node_modules/*',
        // Turns bare-word keys ($_GET[codpag]) into constants ($_GET[\CODPAG]),
        // a fatal error on PHP 8; those keys need quoting instead.
        SensitiveConstantNameRector::class,
        // Resolves functions by name across the whole codebase, but many pages
        // declare their own same-named function with a different signature
        // (eliminarDir() vs eliminarDir($carpeta)), so it strips real arguments.
        RemoveExtraParametersRector::class,
        // match is strict and throws on no match; legacy switches compare
        // loosely against mysqli strings.
        ChangeSwitchToMatchRector::class,
    ])
    ->withFileExtensions(['php', 'inc'])
    ->withPhpSets(php85: true)
    // Legacy pages run to thousands of lines; give each worker room.
    ->withParallel(timeoutSeconds: 600, maxNumberOfProcess: 16, jobSize: 10);
