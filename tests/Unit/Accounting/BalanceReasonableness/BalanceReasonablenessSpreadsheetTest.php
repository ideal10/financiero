<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\BalanceReasonableness;

use App\Accounting\BalanceReasonableness\BalanceReasonablenessLine;
use App\Accounting\BalanceReasonableness\BalanceReasonablenessResult;
use App\Accounting\BalanceReasonableness\BalanceReasonablenessSpreadsheet;
use PHPUnit\Framework\TestCase;

final class BalanceReasonablenessSpreadsheetTest extends TestCase
{
    public function test_it_lists_the_opening_and_chip_balances_and_marks_the_six_digit_accounts_that_differ(): void
    {
        $sheet = (new BalanceReasonablenessSpreadsheet(new BalanceReasonablenessResult([
            new BalanceReasonablenessLine('1110', 'Depósitos', 1500.4, 900.0, false, false),
            new BalanceReasonablenessLine('111005', 'Cuenta corriente', 1500.5, 900.0, false, false),
            new BalanceReasonablenessLine('240101', 'Nacionales', -800.2, -1.0, false, false, '-800'),
            new BalanceReasonablenessLine('111005001', 'Banco uno', 1500.5, 900.0, true, false),
        ])))->build()->getActiveSheet();

        $this->assertSame('VALIDAR SALDOS CHIP', $sheet->getCell('A1')->getValue());
        $this->assertSame(['Trimestre', null, 'Vigencia', null], $sheet->rangeToArray('A2:D2', null, false, false)[0]);
        $this->assertSame(['Cuenta', 'Nombre', 'Saldo Inicial Balance', 'Saldo Final CHIP'], $sheet->rangeToArray('A3:D3')[0]);
        $this->assertSame([
            ['1110', 'Depósitos', 1500.0, 0.0],
            ['111005', 'Cuenta corriente', 1501.0, 0.0],
            ['240101', 'Nacionales', -800.0, -800.0],
            ['111005001', 'Banco uno', 1501.0, 0.0],
        ], $sheet->rangeToArray('A4:D7', null, false, false));
        $fills = array_map(fn (int $row): string => $sheet->getStyle("A{$row}")->getFill()->getFillType() ?? 'none', [4, 5, 6, 7]);
        $this->assertSame(['none', 'solid', 'none', 'none'], $fills);
    }
}
