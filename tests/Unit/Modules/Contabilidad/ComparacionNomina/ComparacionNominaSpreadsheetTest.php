<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionNomina;

use Modules\Contabilidad\ComparacionNomina\ComparacionNominaEntry;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaSpreadsheet;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaStatus;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaSource;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ComparacionNominaSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_settlement_with_its_status_and_the_totals(): void
    {
        $entries = [
            $this->entry('31 (7)', 1500.0, 1500.0, ComparacionNominaStatus::Matching),
            $this->entry('32 (8)', 800.0, 500.0, ComparacionNominaStatus::Difference),
        ];

        $sheet = (new ComparacionNominaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), ComparacionNominaSource::PayrollSettlement2026, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR LIQUIDACIÓN DE NÓMINA - CONTABILIDAD 2026', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Id aprobación (liquidación)', 'Fecha', 'Concepto', 'Valor liquidación', 'Valor contabilidad', 'Diferencia', 'Estado'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame('31 (7)', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertSame('05/03/2026', $sheet->getCell('B7')->getFormattedValue());
        $this->assertSame([1500.0, 1500.0, 0.0], [$sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue()]);
        $this->assertNull($sheet->getCell('G7')->getValue());
        $this->assertSame([300.0, 'Diferencias'], [$sheet->getCell('F8')->getValue(), $sheet->getCell('G8')->getValue()]);
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([2300.0, 2000.0, 300.0], [$sheet->getCell('D9')->getValue(), $sheet->getCell('E9')->getValue(), $sheet->getCell('F9')->getValue()]);
    }

    public function test_the_disbursement_excel_names_its_value_column_egreso(): void
    {
        $sheet = (new ComparacionNominaSpreadsheet(new Issuer('', ''), ComparacionNominaSource::PayrollDisbursement2026, '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame(['Id egreso (orden)', 'Fecha', 'Concepto', 'Valor egreso', 'Valor contabilidad', 'Diferencia', 'Estado'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    public function test_every_source_has_its_own_file_name(): void
    {
        $this->assertSame(
            ['comparar_liquidacion_nomina_hasta_2025.xlsx', 'comparar_liquidacion_nomina_2026.xlsx', 'comparar_egreso_nomina_2026.xlsx'],
            array_map(ComparacionNominaSpreadsheet::fileName(...), ComparacionNominaSource::cases()),
        );
    }

    private function entry(string $label, float $payroll, float $voucher, ComparacionNominaStatus $status): ComparacionNominaEntry
    {
        return new ComparacionNominaEntry($label, '2026-03-05', 'Liquidación de marzo', $payroll, $voucher, $payroll - $voucher, $status, '4', '1', '7');
    }
}
