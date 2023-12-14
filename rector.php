<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\PHPOffice\Set\PHPOfficeSetList;
use Rector\Set\ValueObject\LevelSetList;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->paths([
        __DIR__ . '/FunctionsAux',
        __DIR__ . '/activos_fijos',
        __DIR__ . '/almacen',
        __DIR__ . '/archivos',
        __DIR__ . '/archivosfacsp',
        __DIR__ . '/contabilidad_vue',
        __DIR__ . '/presupuesto_ccpet',
        __DIR__ . '/servicios_publicos',
        __DIR__ . '/tcpdf',
        __DIR__ . '/tcpdf2',
        __DIR__ . '/tesoreria',
        __DIR__ . '/vue',
        __DIR__ . '/ws',
        __DIR__ . '/*.php'
    ]);
	
    $rectorConfig->disableParallel();

    // define sets of rules
    $rectorConfig->sets([
      LevelSetList::UP_TO_PHP_83,
      //PHPOfficeSetList::PHPEXCEL_TO_PHPSPREADSHEET
    ]);
};
