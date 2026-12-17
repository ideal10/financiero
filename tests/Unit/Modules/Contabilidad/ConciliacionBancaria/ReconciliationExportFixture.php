<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ReconciliationEntry;
use Modules\Contabilidad\ConciliacionBancaria\ReconciliationExport;

/**
 * An export of the Conciliación bancaria screen with $count vouchers saved
 * as reconciled and $count not.
 */
final class ReconciliationExportFixture
{
    public static function export(int $count = 2, bool $exportReconciled = false, bool $includeAll = false): ReconciliationExport
    {
        $entries = [];
        for ($index = 1; $index <= $count; $index++) {
            $entry = new ReconciliationEntry("5 {$index}", (string) $index, '5', (string) $index, 'ingreso', '2026-10-05', 'recaudo del mes', (string) (10 + $index), '111005001', '900', 'proveedor', '01', '', 100.0 * $index, 0.0);
            $entries[] = $entry->with(true, true, true, '2026-10-01', '2026-10-31');
            $entries[] = new ReconciliationEntry("6 {$index}", (string) $index, '6', (string) $index, 'egreso', '2026-10-06', 'pago', (string) (20 + $index), '111005001', '901', 'contratista', '01', '', 0.0, 50.0 * $index);
        }
        $entries = array_map(fn (ReconciliationEntry $entry): ReconciliationEntry => $entry->voucherType === '6' ? $entry->with(false, false, true, '', '') : $entry, $entries);

        return new ReconciliationExport('2026-10-01', '2026-10-31', '111005001', 'BANCO DE BOGOTA', 1000.0, 500.0, 900.0, 0.0, 150.0, 300.0, 0.0, 1050.0, -50.0, $exportReconciled, $includeAll, $entries);
    }
}
