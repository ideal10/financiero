<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePrueba;

use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaReport;
use Modules\Contabilidad\BalancePrueba\BalancePruebaSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class BalancePruebaSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_report_filters(): void
    {
        $sheet = $this->sheet($this->report('1', '2', 'ADMINISTRACION'));

        $this->assertSame(['MUNICIPIO', 'NIT 800123-1', 'BALANCE DE PRUEBA'], [$sheet->getCell('B1')->getValue(), $sheet->getCell('B2')->getValue(), $sheet->getCell('B3')->getValue()]);
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Cuentas: 1 - 2   ·   Centro de costo: ADMINISTRACION   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Cuenta', 'Nombre cuenta', 'Saldo inicial', 'Débitos', 'Créditos', 'Saldo final'], $sheet->rangeToArray('A6:F6')[0]);
    }

    public function test_without_filters_it_covers_every_account_and_cost_center(): void
    {
        $spreadsheet = new BalancePruebaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->report());

        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Cuentas: Todas   ·   Centro de costo: Todos', $spreadsheet->subtitle());
    }

    public function test_one_row_per_account_with_the_code_as_a_plain_number_and_the_amounts_as_numbers(): void
    {
        $sheet = $this->sheet($this->report());

        $this->assertSame([111005001, 'BANCO UNO', 100.0, 50.0, 25.0, 125.0], $sheet->rangeToArray('A8:F8', null, false, false)[0]);
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A8')->getDataType());
        $this->assertSame('#,##0.00;[Red]-#,##0.00', $sheet->getStyle('C8')->getNumberFormat()->getFormatCode());
    }

    public function test_a_code_that_is_not_a_plain_number_stays_as_text(): void
    {
        $report = new BalancePruebaReport('', '', '01/01/2026', '31/03/2026', '', [new BalancePruebaLine('1110-A', 'OTRA', 0.0, 0.0, 0.0, 0.0)], 0.0, 0.0, 0.0, 0.0);

        $this->assertSame('1110-A', $this->sheet($report)->getCell('A7')->getValue());
    }

    public function test_the_mayor_accounts_are_bold_and_every_other_row_is_striped(): void
    {
        $sheet = $this->sheet($this->report());

        $this->assertSame([true, false], [$sheet->getStyle('A7')->getFont()->getBold(), $sheet->getStyle('A8')->getFont()->getBold()]);
        $this->assertSame(['none', 'solid'], [$sheet->getStyle('A7')->getFill()->getFillType(), $sheet->getStyle('A8')->getFill()->getFillType()]);
    }

    public function test_the_totals_are_the_report_s_not_the_column_sums(): void
    {
        $sheet = $this->sheet($this->report());

        $this->assertSame(['TOTALES', null, 100.0, 50.0, 25.0, 125.0], $sheet->rangeToArray('A9:F9', null, false, false)[0]);
        $this->assertSame('2 cuentas', $sheet->getCell('A10')->getValue());
    }

    public function test_the_header_is_frozen_and_filterable(): void
    {
        $sheet = $this->sheet($this->report());

        $this->assertSame(['A7', 'A6:F8'], [$sheet->getFreezePane(), $sheet->getAutoFilter()->getRange()]);
    }

    public function test_an_empty_report_has_no_filter_and_zero_totals(): void
    {
        $sheet = $this->sheet(new BalancePruebaReport('', '', '01/01/2026', '31/03/2026', '', [], 0.0, 0.0, 0.0, 0.0));

        $this->assertSame(['TOTALES', '0 cuentas', ''], [$sheet->getCell('A7')->getValue(), $sheet->getCell('A8')->getValue(), $sheet->getAutoFilter()->getRange()]);
    }

    public function test_a_missing_logo_is_left_out(): void
    {
        $sheet = (new BalancePruebaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->report(), '', '/nonexistent/logo.png'))->build()->getActiveSheet();

        $this->assertCount(0, $sheet->getDrawingCollection());
    }

    private function report(string $accountFrom = '', string $accountTo = '', string $costCenter = ''): BalancePruebaReport
    {
        return new BalancePruebaReport($accountFrom, $accountTo, '01/01/2026', '31/03/2026', $costCenter, [
            new BalancePruebaLine('1110', 'DEPOSITOS', 100.0, 50.0, 25.0, 125.0),
            new BalancePruebaLine('111005001', 'BANCO UNO', 100.0, 50.0, 25.004, 124.996),
        ], 100.0, 50.0, 25.0, 125.0);
    }

    private function sheet(BalancePruebaReport $report): Worksheet
    {
        return (new BalancePruebaSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $report, '11/12/2026 10:30'))->build()->getActiveSheet();
    }
}
