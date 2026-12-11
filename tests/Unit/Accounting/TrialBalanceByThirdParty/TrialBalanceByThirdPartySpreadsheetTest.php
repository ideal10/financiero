<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\TrialBalanceByThirdParty;

use App\Accounting\TrialBalance\TrialBalanceLine;
use App\Accounting\TrialBalance\TrialBalanceReport;
use App\Accounting\TrialBalanceByThirdParty\TrialBalanceByThirdPartySpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class TrialBalanceByThirdPartySpreadsheetTest extends TestCase
{
    public function test_it_lays_out_the_legacy_title_block_and_one_row_per_account_or_third_party_without_totals(): void
    {
        $report = new TrialBalanceReport('', '', '01/01/2026', '31/03/2026', '', [
            new TrialBalanceLine('111005001', 'BANCO UNO', 100.0, 50.0, 25.004, 124.996),
            new TrialBalanceLine('01234', 'ANA PEREZ', 0.0, 50.0, 25.004, 0.0),
        ], 100.0, 50.0, 25.0, 125.0);

        $sheet = (new TrialBalanceByThirdPartySpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $report))->build()->getActiveSheet();

        $this->assertSame('MUNICIPIO - 800123-1', $sheet->getCell('A1')->getValue());
        $this->assertSame('BALANCE DE PRUEBA Periodo: 01/01/2026 - 31/03/2026', $sheet->getCell('A2')->getValue());
        $this->assertSame(['CUENTA', 'NOMBRE CUENTA', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'], $sheet->rangeToArray('A3:F3')[0]);
        $this->assertSame(['111005001', 'BANCO UNO', 100.0, 50.0, 25.0, 125.0], $sheet->rangeToArray('A4:F4', null, false, false)[0]);
        $this->assertSame(['01234', 'ANA PEREZ', 0.0, 50.0, 25.0, 0.0], $sheet->rangeToArray('A5:F5', null, false, false)[0]);
        $this->assertNull($sheet->getCell('A6')->getValue());
    }
}
