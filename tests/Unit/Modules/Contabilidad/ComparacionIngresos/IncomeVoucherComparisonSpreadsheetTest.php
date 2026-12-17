<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionIngresos;

use Modules\Contabilidad\ComparacionIngresos\IncomeVoucherComparisonEntry;
use Modules\Contabilidad\ComparacionIngresos\IncomeVoucherComparisonSpreadsheet;
use Modules\Contabilidad\ComparacionIngresos\IncomeVoucherComparisonStatus;
use Modules\Contabilidad\ComparacionIngresos\IncomeVoucherSource;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class IncomeVoucherComparisonSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_income_with_its_status_and_the_totals(): void
    {
        $entries = [
            $this->entry('0045', 1500.0, 1500.0, IncomeVoucherComparisonStatus::Matching),
            $this->entry('0046', 800.0, 500.0, IncomeVoucherComparisonStatus::Difference),
        ];

        $sheet = (new IncomeVoucherComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), IncomeVoucherSource::InternalIncome, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR INGRESOS INTERNOS - CONTABILIDAD', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Id recaudo', 'Fecha', 'Concepto', 'Valor ingreso', 'Valor contabilidad', 'Diferencia', 'Estado'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame('0045', $sheet->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A7')->getDataType());
        $this->assertSame('05/03/2026', $sheet->getCell('B7')->getFormattedValue());
        $this->assertSame([1500.0, 1500.0, 0.0], [$sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue()]);
        $this->assertNull($sheet->getCell('G7')->getValue());
        $this->assertSame([300.0, 'Diferencias'], [$sheet->getCell('F8')->getValue(), $sheet->getCell('G8')->getValue()]);
        $this->assertSame('TOTAL', $sheet->getCell('A9')->getValue());
        $this->assertSame([2300.0, 2000.0, 300.0], [$sheet->getCell('D9')->getValue(), $sheet->getCell('E9')->getValue(), $sheet->getCell('F9')->getValue()]);
    }

    public function test_the_excel_of_the_collections_by_transfer_has_the_payment_method_and_its_totals_move_over(): void
    {
        $entries = [$this->entry('0050', 100.0, 100.0, IncomeVoucherComparisonStatus::WithoutFunds, paymentMethod: 'SSF')];

        $sheet = (new IncomeVoucherComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), IncomeVoucherSource::TransferCollection, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR RECAUDO POR TRANSFERENCIAS - CONTABILIDAD', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Id recaudo', 'Fecha', 'Medio de pago', 'Concepto', 'Valor ingreso', 'Valor contabilidad', 'Diferencia', 'Estado'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['SSF', 'Recaudo de marzo', 100.0, 'SSF'], [$sheet->getCell('C7')->getValue(), $sheet->getCell('D7')->getValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('H7')->getValue()]);
        $this->assertSame([100.0, 100.0, 0.0], [$sheet->getCell('E8')->getValue(), $sheet->getCell('F8')->getValue(), $sheet->getCell('G8')->getValue()]);
    }

    public function test_the_excel_of_a_liquidation_has_its_title_the_status_and_the_totals(): void
    {
        $entries = [
            $this->entry('0007', 1000.0, 1000.0, IncomeVoucherComparisonStatus::Matching),
            $this->entry('0008', 400.0, 0.0, IncomeVoucherComparisonStatus::NoPostingRequired),
        ];

        $sheet = (new IncomeVoucherComparisonSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), IncomeVoucherSource::TransferCollectionLiquidation, '2026-01-01', '2026-03-31', $entries, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('COMPARAR LIQUIDACIÓN RECAUDO TRANSFERENCIA - CONTABILIDAD', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Id recaudo', 'Fecha', 'Concepto', 'Valor ingreso', 'Valor contabilidad', 'Diferencia', 'Estado'], $sheet->rangeToArray('A6:G6', null, false, false)[0]);
        $this->assertSame([400.0, 0.0, 400.0, 'Sin causación contable'], [$sheet->getCell('D8')->getValue(), $sheet->getCell('E8')->getValue(), $sheet->getCell('F8')->getValue(), $sheet->getCell('G8')->getValue()]);
        $this->assertSame([1400.0, 1000.0, 400.0], [$sheet->getCell('D9')->getValue(), $sheet->getCell('E9')->getValue(), $sheet->getCell('F9')->getValue()]);
    }

    public function test_every_source_has_its_own_file_name(): void
    {
        $this->assertSame(
            ['comparar_ingresos_internos.xlsx', 'comparar_recaudo_por_clasificar.xlsx', 'comparar_recaudo_transferencias.xlsx', 'comparar_otros_recaudos.xlsx', 'comparar_retenciones_ica.xlsx', 'comparar_liquidacion_ingresos_internos.xlsx', 'comparar_liquidacion_recaudo_transferencia.xlsx'],
            array_map(IncomeVoucherComparisonSpreadsheet::fileName(...), IncomeVoucherSource::cases()),
        );
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = (new IncomeVoucherComparisonSpreadsheet(new Issuer('', ''), IncomeVoucherSource::OtherCollection, '2026-01-01', '2026-01-31', [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringStartsWith('Del 01/01/2026 al 31/01/2026', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    private function entry(string $id, float $income, float $voucher, IncomeVoucherComparisonStatus $status, ?string $paymentMethod = null): IncomeVoucherComparisonEntry
    {
        return new IncomeVoucherComparisonEntry($id, '2026-03-05', $paymentMethod, 'Recaudo de marzo', $income, $voucher, $income - $voucher, $status, '25', '1');
    }
}
