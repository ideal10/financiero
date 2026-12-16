<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;
use App\Console\Rector\PhpSpreadsheet\ColumnAndRowToCoordinateArrayRector;
use App\Console\Rector\PhpSpreadsheet\ExplicitNumericCastRector;
use App\Console\Rector\PhpSpreadsheet\ExplicitStringDataTypeRector;
use App\Console\Rector\PhpSpreadsheet\StaticCallsRector;
use App\Console\Rector\PhpSpreadsheet\StyleArrayKeysRector;

/**
 * Migrates PHPExcel code to PhpSpreadsheet 5, one module at a time.
 *
 * Takes the place of rector/rector-phpoffice's PHPEXCEL_TO_PHPSPREADSHEET
 * set, which was abandoned in 2022 and does not run on Rector 2. The
 * migration is finished (see PHPSPREADSHEET-MIGRATION.md); the helper script
 * that fed it the paths of one module was removed with tools/.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/phpspreadsheet.php <paths>
 */
return RectorConfig::configure()
    ->withFileExtensions(['php', 'inc'])
    ->withRules([
        // Before ExplicitStringDataTypeRector, which completes the calls it creates.
        ColumnAndRowToCoordinateArrayRector::class,
        ExplicitStringDataTypeRector::class,
        ExplicitNumericCastRector::class,
        StaticCallsRector::class,
        StyleArrayKeysRector::class,
    ])
    ->withConfiguredRule(RenameClassRector::class, [
        'PHPExcel' => 'PhpOffice\PhpSpreadsheet\Spreadsheet',
        'PHPExcel_IOFactory' => 'PhpOffice\PhpSpreadsheet\IOFactory',
        'PHPExcel_Exception' => 'PhpOffice\PhpSpreadsheet\Exception',
        'PHPExcel_Settings' => 'PhpOffice\PhpSpreadsheet\Settings',
        'PHPExcel_NamedRange' => 'PhpOffice\PhpSpreadsheet\NamedRange',
        'PHPExcel_Calculation' => 'PhpOffice\PhpSpreadsheet\Calculation\Calculation',
        'PHPExcel_Cell' => 'PhpOffice\PhpSpreadsheet\Cell\Cell',
        'PHPExcel_Cell_DataType' => 'PhpOffice\PhpSpreadsheet\Cell\DataType',
        'PHPExcel_Cell_DataValidation' => 'PhpOffice\PhpSpreadsheet\Cell\DataValidation',
        'PHPExcel_Cell_Hyperlink' => 'PhpOffice\PhpSpreadsheet\Cell\Hyperlink',
        'PHPExcel_Cell_AdvancedValueBinder' => 'PhpOffice\PhpSpreadsheet\Cell\AdvancedValueBinder',
        'PHPExcel_Cell_DefaultValueBinder' => 'PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder',
        'PHPExcel_RichText' => 'PhpOffice\PhpSpreadsheet\RichText\RichText',
        'PHPExcel_Shared_Date' => 'PhpOffice\PhpSpreadsheet\Shared\Date',
        'PHPExcel_Shared_String' => 'PhpOffice\PhpSpreadsheet\Shared\StringHelper',
        'PHPExcel_Style' => 'PhpOffice\PhpSpreadsheet\Style\Style',
        'PHPExcel_Style_Alignment' => 'PhpOffice\PhpSpreadsheet\Style\Alignment',
        'PHPExcel_Style_Border' => 'PhpOffice\PhpSpreadsheet\Style\Border',
        'PHPExcel_Style_Borders' => 'PhpOffice\PhpSpreadsheet\Style\Borders',
        'PHPExcel_Style_Color' => 'PhpOffice\PhpSpreadsheet\Style\Color',
        'PHPExcel_Style_Conditional' => 'PhpOffice\PhpSpreadsheet\Style\Conditional',
        'PHPExcel_Style_Fill' => 'PhpOffice\PhpSpreadsheet\Style\Fill',
        'PHPExcel_Style_Font' => 'PhpOffice\PhpSpreadsheet\Style\Font',
        'PHPExcel_Style_NumberFormat' => 'PhpOffice\PhpSpreadsheet\Style\NumberFormat',
        'PHPExcel_Style_Protection' => 'PhpOffice\PhpSpreadsheet\Style\Protection',
        'PHPExcel_Worksheet' => 'PhpOffice\PhpSpreadsheet\Worksheet\Worksheet',
        'PHPExcel_Worksheet_Drawing' => 'PhpOffice\PhpSpreadsheet\Worksheet\Drawing',
        'PHPExcel_Worksheet_MemoryDrawing' => 'PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing',
        'PHPExcel_Worksheet_PageSetup' => 'PhpOffice\PhpSpreadsheet\Worksheet\PageSetup',
        'PHPExcel_Reader_Exception' => 'PhpOffice\PhpSpreadsheet\Reader\Exception',
        'PHPExcel_Reader_Excel2007' => 'PhpOffice\PhpSpreadsheet\Reader\Xlsx',
        'PHPExcel_Reader_Excel5' => 'PhpOffice\PhpSpreadsheet\Reader\Xls',
        'PHPExcel_Reader_CSV' => 'PhpOffice\PhpSpreadsheet\Reader\Csv',
        'PHPExcel_Writer_Exception' => 'PhpOffice\PhpSpreadsheet\Writer\Exception',
        'PHPExcel_Writer_Excel2007' => 'PhpOffice\PhpSpreadsheet\Writer\Xlsx',
        'PHPExcel_Writer_Excel5' => 'PhpOffice\PhpSpreadsheet\Writer\Xls',
        'PHPExcel_Writer_CSV' => 'PhpOffice\PhpSpreadsheet\Writer\Csv',
    ]);
// Names are written fully qualified; app/Console/Rector/config/phpspreadsheet-import-names.php
// then turns them into `use` imports without reprinting the file.
