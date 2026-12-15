<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\StaticCall\RemoveParentCallWithoutParentRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php73\Rector\ConstFetch\SensitiveConstantNameRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Tools\Rector\QuoteBareWordArrayKeyRector;

/**
 * Upgrades the legacy codebase to PHP 8.5 syntax and semantics.
 *
 * Successor of upstream/php82's rector.php (Rector 0.18, PHP 8.3 sets,
 * single-process). Paths are an allowlist of the tracked first-party
 * directories, so gitignored data and vendored libraries on disk (archivos/,
 * tcpdf2/, ...) are never touched.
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
        __DIR__.'/app',
        __DIR__.'/ams',
        __DIR__.'/modules',
        __DIR__.'/api',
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
        __DIR__.'/tests',
        __DIR__.'/tools',
        __DIR__.'/transporte',
        __DIR__.'/vue',
        __DIR__.'/ws',
    ])
    ->withSkip([
        __DIR__.'/rector.php',
        __DIR__.'/tools/rector',
        // Per-environment, gitignored credentials files.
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
        // Adds `: never` to the die()-terminated controller actions and
        // helpers; no runtime benefit, and a `return` added to one later
        // becomes a fatal TypeError.
        ReturnNeverTypeRector::class,
        // The MVC base classes (Controllers, Mysql) are require'd at runtime,
        // not autoloaded, so Rector sees `extends Controllers` as unresolvable
        // and deletes the parent::__construct() call (see ecee1bbee).
        RemoveParentCallWithoutParentRector::class,
    ])
    ->withFileExtensions(['php', 'inc'])
    ->withPhpSets(php85: true)
    // Constants defined by shared includes, so a bare word with one of these
    // names in another file is a real constant. Names a file defines itself
    // are detected by the rule.
    ->withConfiguredRule(QuoteBareWordArrayKeyRector::class, [
        // dirs.php
        'ROOT_PATH', 'CONTROLLERS_PATH', 'MODELS_PATH', 'VENDOR_PATH',
        // Librerias/core/Helpers.php
        'ESTADOS', 'BASE_URL', 'CANT_BTNS', 'URL',
        // funciones.inc
        'URL_LEGACY', 'BASE_URL_LEGACY',
        // ams/Helpers.php
        'AMS_API_PATH',
        // Modelos/Tesoreria/{Predial,Industria}/Contabilidad*Shared.php
        'PREDIAL_TIPO_COMP_RECIBO_CAJA', 'PREDIAL_CENTRO_COSTO', 'PREDIAL_CAMPO_POR_CONCEPTO',
        'ICA_TIPO_COMP_RECIBO_CAJA', 'ICA_TIPO_RECIBO', 'ICA_CENTRO_COSTO',
        'ICA_SECCION_PRESUPUESTAL_DEFECTO', 'ICA_TOLERANCIA_REDONDEO',
    ])
    // Legacy pages run to thousands of lines; give each worker room.
    ->withParallel(timeoutSeconds: 600, maxNumberOfProcess: 16, jobSize: 10);
