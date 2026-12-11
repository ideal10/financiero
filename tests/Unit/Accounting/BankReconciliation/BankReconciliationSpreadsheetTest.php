<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\BankReconciliation;

use App\Accounting\BankReconciliation\BankReconciliationLine;
use App\Accounting\BankReconciliation\BankReconciliationSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class BankReconciliationSpreadsheetTest extends TestCase
{
    public function test_it_writes_the_legacy_columns_with_the_amounts_as_the_screen_printed_them(): void
    {
        $sheet = (new BankReconciliationSpreadsheet([
            BankReconciliationLine::compute('111005001', 'Banco A', 1234.5, 1234.5, 1234.5),
            BankReconciliationLine::compute('111005002', 'Banco B', null, null, -800.0),
        ]))->build()->getActiveSheet();

        $this->assertSame('CONCILIACION BANCARIA', $sheet->getCell('A1')->getValue());
        $this->assertSame(['No', 'CUENTA CONTABLE', 'BANCO', 'SALDO EXTRACTO', 'SALDO EXTRACTO CALC', 'DIFERENCIA', 'SALDO LIBROS', 'ESTADO'], $sheet->rangeToArray('A2:H2')[0]);
        $this->assertSame([1, '111005001', 'Banco A', '$1.234,50', '$1.234,50', '$0,00', '$1.234,50', 'Conciliado'], $sheet->rangeToArray('A3:H3', null, false, false)[0]);
        $this->assertSame([2, '111005002', 'Banco B', '$0,00', '$0,00', '$0,00', '$-800,00', 'Sin Conciliar'], $sheet->rangeToArray('A4:H4', null, false, false)[0]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D3')->getDataType());
    }

    public function test_it_writes_only_the_headers_with_no_rows(): void
    {
        $sheet = (new BankReconciliationSpreadsheet([]))->build()->getActiveSheet();

        $this->assertSame(2, $sheet->getHighestRow());
    }
}
