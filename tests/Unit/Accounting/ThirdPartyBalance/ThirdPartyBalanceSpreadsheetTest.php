<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\ThirdPartyBalance;

use App\Accounting\ThirdPartyBalance\ThirdPartyBalanceLine;
use App\Accounting\ThirdPartyBalance\ThirdPartyBalanceResult;
use App\Accounting\ThirdPartyBalance\ThirdPartyBalanceSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ThirdPartyBalanceSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_line_with_cents_and_no_totals(): void
    {
        $line = new ThirdPartyBalanceLine('111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 1300.0, 250.004, 0.0, 1550.004);
        $report = new ThirdPartyBalanceResult([$line], 1300.0, 250.004, 0.0, 1550.004);

        $sheet = (new ThirdPartyBalanceSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $report, '2026-03-01 - 2026-03-31'))->build()->getActiveSheet();

        $this->assertSame('MUNICIPIO - 800123-1', $sheet->getCell('A1')->getValue());
        $this->assertSame('AUXILIAR CONTABILIDAD CUENTA TERCERO - Periodo: 2026-03-01 - 2026-03-31', $sheet->getCell('A2')->getValue());
        $this->assertSame(['CUENTA', 'CONCEPTO', 'TERCERO', 'NOMBRE TERCERO', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO'], $sheet->rangeToArray('A3:H3', null, false, false)[0]);
        $this->assertSame(['111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 1300.0, 250.0, 0.0, 1550.0], $sheet->rangeToArray('A4:H4', null, false, false)[0]);
        $this->assertNull($sheet->getCell('A5')->getValue());
    }
}
