<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\TrialBalance;

use App\Accounting\TrialBalance\TrialBalanceLine;
use App\Accounting\TrialBalance\TrialBalanceReport;
use App\Accounting\TrialBalance\TrialBalanceSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class TrialBalanceSpreadsheetTest extends TestCase
{
    public function test_it_lays_out_the_title_block_and_one_row_per_account_with_the_parents_in_bold(): void
    {
        $report = new TrialBalanceReport('', '', '01/01/2026', '31/03/2026', '', [
            new TrialBalanceLine('1110', 'DEPOSITOS', 100.0, 50.0, 25.0, 125.0),
            new TrialBalanceLine('111005001', 'BANCO UNO', 100.0, 50.0, 25.004, 124.996),
        ], 100.0, 50.0, 25.0, 125.0);

        $sheet = (new TrialBalanceSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $report))->build()->getActiveSheet();

        $this->assertSame(['MUNICIPIO', '800123-1', 'Balance de prueba', '01/01/2026 - 31/03/2026'], [
            $sheet->getCell('A1')->getValue(), $sheet->getCell('A2')->getValue(), $sheet->getCell('A3')->getValue(), $sheet->getCell('A4')->getValue(),
        ]);
        $this->assertSame(['CUENTA', 'NOMBRE CUENTA', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'], $sheet->rangeToArray('A5:F5')[0]);
        $this->assertSame([111005001.0, 'BANCO UNO', 100.0, 50.0, 25.0, 125.0], $sheet->rangeToArray('A7:F7', null, false, false)[0]);
        $this->assertTrue($sheet->getStyle('A6')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A7')->getFont()->getBold());
        $this->assertNull($sheet->getCell('A8')->getValue());
    }
}
