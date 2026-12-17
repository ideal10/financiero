<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionBancoEgresoNomina;

use Modules\Contabilidad\ComparacionBancoEgresoNomina\PayrollDisbursementComparisonEntry;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\PayrollDisbursementComparisonSpreadsheet;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\PayrollDisbursementComparisonStatus;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class PayrollDisbursementComparisonSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_disbursement_with_its_status_and_the_totals(): void
    {
        $entries = [
            $this->entry('0045', 1500.0, 1500.0, PayrollDisbursementComparisonStatus::Matching),
            $this->entry('0046', 800.0, 500.0, PayrollDisbursementComparisonStatus::StatusMismatch, isReversedText: true),
        ];

        $sheet = (new PayrollDisbursementComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR VALOR BANCO - EGRESO NÓMINA NETO', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Id egreso', 'Fecha', 'Medio de pago', 'Concepto', 'Tesorería: valor total', 'Contabilidad: valor total', 'Diferencia', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('0045', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertSame('05/03/2026', $sheet->getCell('B7')->getFormattedValue());
        $this->assertSame(1500.0, $sheet->getCell('E7')->getValue());
        $this->assertNull($sheet->getCell('H7')->getValue());
        $this->assertSame(300.0, $sheet->getCell('G8')->getValue());
        $this->assertSame('Estado distinto · Reversado', $sheet->getCell('H8')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([2300.0, 2000.0, 300.0], [$sheet->getCell('E9')->getValue(), $sheet->getCell('F9')->getValue(), $sheet->getCell('G9')->getValue()]);
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = (new PayrollDisbursementComparisonSpreadsheet(new Issuer('', ''), '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Del 01/01/2026 al 31/01/2026', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    private function entry(string $id, float $treasury, float $accounting, PayrollDisbursementComparisonStatus $status, bool $isReversedText = false): PayrollDisbursementComparisonEntry
    {
        return new PayrollDisbursementComparisonEntry($id, '2026-03-05', 'CSF', 'Nómina marzo', $treasury, $accounting, $treasury - $accounting, $status, $isReversedText, '4', '17', $id);
    }
}
