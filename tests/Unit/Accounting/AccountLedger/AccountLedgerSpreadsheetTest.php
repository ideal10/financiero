<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\AccountLedger;

use App\Accounting\AccountLedger\AccountLedgerEntry;
use App\Accounting\AccountLedger\AccountLedgerResult;
use App\Accounting\AccountLedger\AccountLedgerSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class AccountLedgerSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_entry_and_the_totals(): void
    {
        $sheet = $this->spreadsheet()->build()->getActiveSheet();

        $this->assertSame(['MUNICIPIO', '800123-1', 'Movimientos contables', '2026-03-01 - 2026-03-31', '111005001 - BANCO UNO'], array_map(
            fn (int $row): mixed => $sheet->getCell("A{$row}")->getValue(),
            [1, 2, 3, 4, 5],
        ));
        $this->assertSame('NUEVO SALDO', $sheet->getCell('J6')->getValue());
        $this->assertSame(['2026-03-10', 'Recibo', '2', '01', '1001 - ANA PEREZ', 'Pago', 1300.0, 250.0, 0.0, 1550.0], $sheet->rangeToArray('A7:J7', null, false, false)[0]);
        $this->assertSame(['Totales:', 1300.0, 250.0, 0.0, 1550.0], $sheet->rangeToArray('F8:J8', null, false, false)[0]);
    }

    public function test_the_detailed_excel_carries_the_account_and_third_party_columns(): void
    {
        $sheet = $this->spreadsheet()->buildDetailed()->getActiveSheet();

        $this->assertSame('MUNICIPIO - 800123-1', $sheet->getCell('A1')->getValue());
        $this->assertSame('MOVIMIENTOS CONTABLES - Periodo: 2026-03-01 - 2026-03-31', $sheet->getCell('A2')->getValue());
        $this->assertSame(
            ['2026-03-10', 'Recibo', '2', '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Pago', 1300.0, 250.0, 0.0, 1550.0],
            $sheet->rangeToArray('A4:M4', null, false, false)[0],
        );
        $this->assertNull($sheet->getCell('A5')->getValue());
    }

    private function spreadsheet(): AccountLedgerSpreadsheet
    {
        $entry = new AccountLedgerEntry('2026-03-10', 5, 'Recibo', '2', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Pago', 1300.0, 250.0, 0.0, 1550.0);
        $ledger = new AccountLedgerResult('111005001', 'BANCO UNO', 1300.0, [$entry], 250.0, 0.0, 1550.0);

        return new AccountLedgerSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $ledger, '2026-03-01 - 2026-03-31');
    }
}
