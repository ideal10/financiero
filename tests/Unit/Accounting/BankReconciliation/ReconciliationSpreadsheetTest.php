<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\BankReconciliation;

use App\Accounting\BankReconciliation\ReconciliationSpreadsheet;
use PHPUnit\Framework\TestCase;

final class ReconciliationSpreadsheetTest extends TestCase
{
    public function test_it_writes_the_balances_in_the_legacy_cells(): void
    {
        $sheet = (new ReconciliationSpreadsheet(ReconciliationExportFixture::export()))->build()->getActiveSheet();

        $this->assertSame(
            ['CONTABILIDAD', 'CONCILIACIÓN BANCARIA', 'Desde 01/10/2026 Hasta 31/10/2026', '111005001-BANCO DE BOGOTA', 1000.0, 500.0, 900.0, 0.0, 150.0, 300.0, 0.0, 1050.0, -50.0, 'No conciliado'],
            array_map(fn (string $cell): mixed => $sheet->getCell($cell)->getValue(), ['A1', 'A2', 'E3', 'E4', 'E5', 'G5', 'J5', 'C7', 'E7', 'G7', 'J7', 'E8', 'G8', 'J8']),
        );
    }

    public function test_switch_off_writes_the_not_reconciled_vouchers_from_row_9(): void
    {
        $sheet = (new ReconciliationSpreadsheet(ReconciliationExportFixture::export()))->build()->getActiveSheet();

        $this->assertSame(['No conciliados', 'Id', '21', '06/10/2026', 'egreso', 'Total', 150.0], [
            $sheet->getCell('A9')->getValue(), $sheet->getCell('A10')->getValue(), $sheet->getCell('A11')->getValue(),
            $sheet->getCell('B11')->getValue(), $sheet->getCell('C11')->getValue(),
            $sheet->getCell('A13')->getValue(), $sheet->getCell('J13')->getValue(),
        ]);
        $this->assertNull($sheet->getCell('A14')->getValue());
    }

    public function test_excel_todos_adds_the_reconciled_vouchers_after_them(): void
    {
        $sheet = (new ReconciliationSpreadsheet(ReconciliationExportFixture::export(includeAll: true)))->build()->getActiveSheet();

        $this->assertSame(['Conciliados', 'Id', '11', '31/10/2026', 300.0], [
            $sheet->getCell('A14')->getValue(), $sheet->getCell('A15')->getValue(), $sheet->getCell('A16')->getValue(),
            $sheet->getCell('H16')->getValue(), $sheet->getCell('I18')->getValue(),
        ]);
    }

    public function test_switch_on_writes_only_the_reconciled_vouchers_from_row_11(): void
    {
        $sheet = (new ReconciliationSpreadsheet(ReconciliationExportFixture::export(exportReconciled: true)))->build()->getActiveSheet();

        $this->assertSame([null, 'Conciliados', 'Id', '11'], [
            $sheet->getCell('A9')->getValue(), $sheet->getCell('A11')->getValue(), $sheet->getCell('A12')->getValue(), $sheet->getCell('A13')->getValue(),
        ]);
    }
}
