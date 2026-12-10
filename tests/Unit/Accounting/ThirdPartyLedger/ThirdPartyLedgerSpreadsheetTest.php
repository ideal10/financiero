<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\ThirdPartyLedger;

use App\Accounting\ThirdPartyLedger\ThirdPartyLedgerEntry;
use App\Accounting\ThirdPartyLedger\ThirdPartyLedgerResult;
use App\Accounting\ThirdPartyLedger\ThirdPartyLedgerSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ThirdPartyLedgerSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_line_and_the_totals_under_the_title_block(): void
    {
        $entry = new ThirdPartyLedgerEntry('2026-03-10', '5', 'Recibo', '2', '2', '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Abono', 300.0, 250.0, 0.0, 45703413.38499999);
        $ledger = new ThirdPartyLedgerResult('1001', 'ANA PEREZ', 300.0, [$entry], 250.0, 0.0, 550.0);

        $sheet = (new ThirdPartyLedgerSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $ledger, '2026-03-01 - 2026-03-31'))->build()->getActiveSheet();

        $this->assertSame(['MUNICIPIO', '800123-1', 'Movimientos contables', '2026-03-01 - 2026-03-31'], array_map(fn (int $row): mixed => $sheet->getCell("A{$row}")->getValue(), [1, 2, 3, 4]));
        $this->assertSame(['FECHA', 'TIPO COMP', 'NO COMP', 'CC', 'CUENTA', 'CONCEPTO', 'TERCERO', 'NOMBRE TERCERO', 'SALDO ANT.', 'DEBITO', 'CREDITO', 'NUEVO SALDO'], $sheet->rangeToArray('A5:L5', null, false, false)[0]);
        $this->assertSame(['2026-03-10', 'Recibo', '2', '01', '111005001 - BANCO UNO', 'Abono', '1001', 'ANA PEREZ', 300.0, 250.0, 0.0, 45703413.385], $sheet->rangeToArray('A6:L6', null, false, false)[0]);
        $this->assertSame(['Totales:', 300.0, 250.0, 0.0, 550.0], $sheet->rangeToArray('H7:L7', null, false, false)[0]);
        $this->assertSame('AUXILIAR TERCERO CUENTA', $sheet->getTitle());
    }
}
