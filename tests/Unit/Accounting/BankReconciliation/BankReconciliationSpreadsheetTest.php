<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\BankReconciliation;

use App\Accounting\BankReconciliation\BankReconciliationLine;
use App\Accounting\BankReconciliation\BankReconciliationSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class BankReconciliationSpreadsheetTest extends TestCase
{
    public function test_it_writes_the_entity_the_title_and_the_period_on_top(): void
    {
        $sheet = $this->sheet([]);

        $this->assertSame('MUNICIPIO DE PRUEBA', $sheet->getCell('B1')->getValue());
        $this->assertSame('NIT 800.123.456-7', $sheet->getCell('B2')->getValue());
        $this->assertSame('INFORME CONCILIACIÓN BANCARIA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/10/2026 al 31/10/2026   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['N°', 'Cuenta contable', 'Banco', 'Saldo extracto', 'Saldo extracto calc', 'Diferencia', 'Saldo libros', 'Estado'], $sheet->rangeToArray('A6:H6')[0]);
    }

    public function test_it_leaves_the_period_out_without_dates(): void
    {
        $spreadsheet = new BankReconciliationSpreadsheet(new Issuer('MUNICIPIO DE PRUEBA', '800.123.456-7'), [], '', '', '11/12/2026 10:30');

        $this->assertSame('Generado el 11/12/2026 10:30', $spreadsheet->subtitle());
    }

    public function test_it_writes_a_numbered_row_per_account_with_the_amounts_as_numbers(): void
    {
        $sheet = $this->sheet([
            BankReconciliationLine::compute('111005001', 'Banco A', 1234.5, 1234.5, 1234.5),
            BankReconciliationLine::compute('111005002', 'Banco B', null, null, -800.0),
            BankReconciliationLine::compute('111005003', 'Banco C', 500.0, 300.0, 300.0),
        ]);

        $this->assertSame([1, '111005001', 'Banco A', 1234.5, 1234.5, 0.0, 1234.5, 'Conciliado'], $sheet->rangeToArray('A7:H7', null, false, false)[0]);
        $this->assertSame([2, '111005002', 'Banco B', 0.0, 0.0, 0.0, -800.0, 'Sin Conciliar'], $sheet->rangeToArray('A8:H8', null, false, false)[0]);
        $this->assertSame('En Proceso', $sheet->getCell('H9')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('D7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B7')->getDataType());
        $this->assertSame('D0FAE5', $sheet->getStyle('H7')->getFill()->getStartColor()->getRGB());
        $this->assertSame('FEF3C7', $sheet->getStyle('H9')->getFill()->getStartColor()->getRGB());
        $this->assertSame('B91C1C', $sheet->getStyle('F9')->getFont()->getColor()->getRGB());
    }

    public function test_it_sums_the_accounts_and_counts_each_status_at_the_bottom(): void
    {
        $sheet = $this->sheet([
            BankReconciliationLine::compute('111005001', 'Banco A', 1234.5, 1234.5, 1234.5),
            BankReconciliationLine::compute('111005002', 'Banco B', null, null, -800.0),
            BankReconciliationLine::compute('111005003', 'Banco C', 500.0, 300.0, 300.0),
        ]);

        $this->assertSame('TOTAL 3 CUENTAS', $sheet->getCell('A10')->getValue());
        $this->assertSame('=SUM(D7:D9)', $sheet->getCell('D10')->getValue());
        $this->assertEqualsWithDelta(1734.5, $sheet->getCell('D10')->getCalculatedValue(), 0.001);
        $this->assertEqualsWithDelta(200.0, $sheet->getCell('F10')->getCalculatedValue(), 0.001);
        $this->assertEqualsWithDelta(734.5, $sheet->getCell('G10')->getCalculatedValue(), 0.001);
        $this->assertSame('1 Conciliado   ·   1 En Proceso   ·   1 Sin Conciliar', $sheet->getCell('A11')->getValue());
    }

    public function test_it_freezes_and_filters_the_header_and_prints_landscape(): void
    {
        $sheet = $this->sheet([BankReconciliationLine::compute('111005001', 'Banco A', 10.0, 10.0, 10.0)]);

        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:H7', $sheet->getAutoFilter()->getRange());
        $this->assertSame(PageSetup::ORIENTATION_LANDSCAPE, $sheet->getPageSetup()->getOrientation());
        $this->assertSame(1, $sheet->getPageSetup()->getFitToWidth());
    }

    public function test_it_writes_zero_totals_and_no_filter_with_no_rows(): void
    {
        $sheet = $this->sheet([]);

        $this->assertSame('TOTAL 0 CUENTAS', $sheet->getCell('A7')->getValue());
        $this->assertSame('=0', $sheet->getCell('D7')->getValue());
        $this->assertSame('', $sheet->getAutoFilter()->getRange());
        $this->assertSame(7, $sheet->getHighestRow());
    }

    /**
     * @param  list<BankReconciliationLine>  $lines
     */
    private function sheet(array $lines): Worksheet
    {
        return (new BankReconciliationSpreadsheet(
            new Issuer('MUNICIPIO DE PRUEBA', '800.123.456-7'),
            $lines,
            '2026-10-01',
            '2026-10-31',
            '11/12/2026 10:30',
        ))->build()->getActiveSheet();
    }
}
