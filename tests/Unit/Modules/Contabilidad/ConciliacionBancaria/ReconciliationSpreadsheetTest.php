<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ReconciliationExport;
use Modules\Contabilidad\ConciliacionBancaria\ReconciliationSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class ReconciliationSpreadsheetTest extends TestCase
{
    public function test_it_writes_the_account_and_the_period_on_top_and_the_balances_in_the_notes(): void
    {
        $sheet = $this->sheet(ReconciliationExportFixture::export());

        $this->assertSame('CONCILIACIÓN BANCARIA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Cuenta 111005001 - BANCO DE BOGOTA   ·   Del 01/10/2026 al 31/10/2026   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Id', 'Fecha', 'Nombre comprobante', 'Nro', 'C.C', 'Tercero', 'Detalle', 'Fecha de conciliación', 'Débito', 'Crédito'],
            $sheet->rangeToArray('A6:J6', null, false, false)[0],
        );
        $last = $sheet->getHighestRow();
        $this->assertSame([
            'Saldo extracto bancario: $1.000,00   ·   Saldo inicial libros: $500,00   ·   Saldo final libros: $900,00',
            'No conciliados: débito $0,00, crédito $150,00   ·   Conciliados: débito $300,00, crédito $0,00',
            'Saldo extracto calculado: $1.050,00   ·   Diferencia: $-50,00   ·   Estado: No conciliado',
        ], [$sheet->getCell('A'.($last - 2))->getValue(), $sheet->getCell('A'.($last - 1))->getValue(), $sheet->getCell("A{$last}")->getValue()]);
    }

    public function test_switch_off_writes_only_the_not_reconciled_vouchers_with_their_subtotal(): void
    {
        $sheet = $this->sheet(ReconciliationExportFixture::export());

        $this->assertSame('No conciliados', $sheet->getCell('A7')->getValue());
        $this->assertSame(['21', '06/10/2026', 'egreso', '1', '01', 'contratista', 'pago', null, '0.00', '50.00'], $sheet->rangeToArray('A8:J8', null, true, true)[0]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A8')->getDataType());
        $this->assertSame('Total no conciliados', $sheet->getCell('G10')->getValue());
        $this->assertSame(150.0, $sheet->getCell('J10')->getValue());
        $this->assertSame('Saldo extracto bancario', substr((string) $sheet->getCell('A11')->getValue(), 0, 23));
    }

    public function test_excel_todos_adds_the_reconciled_vouchers_after_them(): void
    {
        $sheet = $this->sheet(ReconciliationExportFixture::export(includeAll: true));

        $this->assertSame('Conciliados', $sheet->getCell('A11')->getValue());
        $this->assertSame(['11', '31/10/2026', 100.0], [$sheet->getCell('A12')->getValue(), $sheet->getCell('H12')->getFormattedValue(), $sheet->getCell('I12')->getValue()]);
        $this->assertSame('Total conciliados', $sheet->getCell('G14')->getValue());
        $this->assertSame(300.0, $sheet->getCell('I14')->getValue());
    }

    public function test_switch_on_writes_only_the_reconciled_vouchers(): void
    {
        $sheet = $this->sheet(ReconciliationExportFixture::export(exportReconciled: true));

        $this->assertSame(['Conciliados', '11', '12', 'Total conciliados'], [
            $sheet->getCell('A7')->getValue(), $sheet->getCell('A8')->getValue(), $sheet->getCell('A9')->getValue(), $sheet->getCell('G10')->getValue(),
        ]);
    }

    private function sheet(ReconciliationExport $export): Worksheet
    {
        return (new ReconciliationSpreadsheet(new Issuer('MUNICIPIO DE PRUEBA', '800.123.456-7'), $export, '11/12/2026 10:30'))->build()->getActiveSheet();
    }
}
