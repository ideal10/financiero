<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaLine;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaStatus;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class ConciliacionBancariaSpreadsheetTest extends TestCase
{
    public function test_it_writes_the_entity_the_title_and_the_period_on_top(): void
    {
        $sheet = $this->sheet([]);

        $this->assertSame('MUNICIPIO DE PRUEBA', $sheet->getCell('B1')->getValue());
        $this->assertSame('INFORME CONCILIACIÓN BANCARIA', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/10/2026 al 31/10/2026   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['N°', 'Cuenta contable', 'Banco', 'Saldo extracto', 'Saldo extracto calc', 'Diferencia', 'Saldo libros', 'Estado'], $sheet->rangeToArray('A6:H6')[0]);
    }

    public function test_it_writes_a_numbered_row_per_account_with_typed_amounts_and_its_status(): void
    {
        $sheet = $this->sheet($this->lines());

        $this->assertSame([1, '111005001', 'Banco A', 1234.5, 1234.5, 0.0, 1234.5, 'Conciliado'], $sheet->rangeToArray('A7:H7', null, false, false)[0]);
        $this->assertSame([2, '111005002', 'Banco B', 0.0, 0.0, 0.0, -800.0, 'Sin Conciliar'], $sheet->rangeToArray('A8:H8', null, false, false)[0]);
        $this->assertSame('En Proceso', $sheet->getCell('H9')->getValue());
        $this->assertSame(200.0, $sheet->getCell('F9')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('D7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B7')->getDataType());
    }

    public function test_it_sums_the_accounts_and_counts_each_status_at_the_bottom(): void
    {
        $sheet = $this->sheet($this->lines());

        $this->assertSame('TOTAL 3 CUENTAS', $sheet->getCell('A10')->getValue());
        $this->assertSame([1734.5, 1534.5, 200.0, 734.5], [$sheet->getCell('D10')->getValue(), $sheet->getCell('E10')->getValue(), $sheet->getCell('F10')->getValue(), $sheet->getCell('G10')->getValue()]);
        $this->assertSame('1 Conciliado   ·   1 En Proceso   ·   1 Sin Conciliar', $sheet->getCell('A11')->getValue());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:H9', $sheet->getAutoFilter()->getRange());
    }

    public function test_an_empty_report_keeps_its_heading_and_zero_totals(): void
    {
        $sheet = $this->sheet([]);

        $this->assertSame('TOTAL 0 CUENTAS', $sheet->getCell('A7')->getValue());
        $this->assertSame(7, $sheet->getHighestRow());
    }

    public function test_it_counts_the_accounts_of_each_status(): void
    {
        $this->assertSame([1, 1, 1], ConciliacionBancariaSpreadsheet::statusCounts($this->lines()));
        $this->assertSame('', ConciliacionBancariaSpreadsheet::statusSummary([]));
    }

    /**
     * @return list<ConciliacionBancariaLine>
     */
    private function lines(): array
    {
        return [
            new ConciliacionBancariaLine('111005001', 'Banco A', 1234.5, 1234.5, 0.0, 1234.5, ConciliacionBancariaStatus::Reconciled),
            new ConciliacionBancariaLine('111005002', 'Banco B', 0.0, 0.0, 0.0, -800.0, ConciliacionBancariaStatus::NotReconciled),
            new ConciliacionBancariaLine('111005003', 'Banco C', 500.0, 300.0, 200.0, 300.0, ConciliacionBancariaStatus::InProgress),
        ];
    }

    /**
     * @param  list<ConciliacionBancariaLine>  $lines
     */
    private function sheet(array $lines): Worksheet
    {
        return (new ConciliacionBancariaSpreadsheet(
            new Issuer('MUNICIPIO DE PRUEBA', '800.123.456-7'),
            $lines,
            new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'),
            '11/12/2026 10:30',
        ))->build()->getActiveSheet();
    }
}
