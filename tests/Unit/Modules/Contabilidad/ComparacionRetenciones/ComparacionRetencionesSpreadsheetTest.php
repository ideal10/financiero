<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRetenciones;

use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesEntry;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesMode;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesSpreadsheet;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesStatus;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class ComparacionRetencionesSpreadsheetTest extends TestCase
{
    public function test_the_excel_of_the_obligations_lists_each_with_its_status_and_the_totals(): void
    {
        $entries = [
            $this->entry('0045', 1500.4, 1500.4, 200.0, 200.0, ComparacionRetencionesStatus::Matching),
            $this->entry('0046', 800.0, 500.0, 100.0, 0.0, ComparacionRetencionesStatus::Reversed),
        ];

        $sheet = (new ComparacionRetencionesSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), ComparacionRetencionesMode::Payable, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR VALOR CXP CONTABILIDAD - CXP TESORERÍA (RETENCIONES)', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Num. obligación', 'Fecha', 'Concepto', 'Tesorería: valor total', 'Contabilidad: valor total', 'Tesorería: retenciones', 'Contabilidad: retenciones', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('0045', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertSame('05/03/2026', $sheet->getCell('B7')->getFormattedValue());
        $this->assertSame([1500.0, 1500.0, 200.0, 200.0], [$sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue(), $sheet->getCell('G7')->getValue()]);
        $this->assertNull($sheet->getCell('H7')->getValue());
        $this->assertSame('Reversado', $sheet->getCell('H8')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([2300.0, 2000.0, 300.0, 200.0], [$sheet->getCell('D9')->getValue(), $sheet->getCell('E9')->getValue(), $sheet->getCell('F9')->getValue(), $sheet->getCell('G9')->getValue()]);
    }

    public function test_the_excel_of_the_disbursements_has_the_payment_method(): void
    {
        $entries = [$this->entry('0050', 100.0, 90.0, 10.0, 10.0, ComparacionRetencionesStatus::WithoutFunds, 'SSF')];

        $sheet = (new ComparacionRetencionesSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), ComparacionRetencionesMode::Disbursement, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame(['Num. egreso', 'Fecha', 'Medio de pago', 'Concepto'], $sheet->rangeToArray('A6:D6', null, false, false)[0]);
        $this->assertSame(['SSF', 100.0, 'SSF'], [$sheet->getCell('C7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('I7')->getValue()]);
        $this->assertSame([100.0, 90.0, 10.0, 10.0], [$sheet->getCell('E8')->getValue(), $sheet->getCell('F8')->getValue(), $sheet->getCell('G8')->getValue(), $sheet->getCell('H8')->getValue()]);
    }

    public function test_every_mode_has_its_own_file_name(): void
    {
        $this->assertSame(['comparar_retenciones_cxp.xlsx', 'comparar_retenciones_egreso.xlsx'], array_map(fn (ComparacionRetencionesMode $mode): string => $mode->fileName(), ComparacionRetencionesMode::cases()));
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = (new ComparacionRetencionesSpreadsheet(new Issuer('', ''), ComparacionRetencionesMode::Payable, '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Del 01/01/2026 al 31/01/2026', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    private function entry(string $id, float $treasuryTotal, float $voucherTotal, float $treasuryWithholdings, float $voucherWithholdings, ComparacionRetencionesStatus $status, ?string $paymentMethod = null): ComparacionRetencionesEntry
    {
        return new ComparacionRetencionesEntry($id, '2026-03-05', 'Pago marzo', $paymentMethod, $treasuryTotal, $voucherTotal, $treasuryWithholdings, $voucherWithholdings, $status, '2', '11');
    }
}
