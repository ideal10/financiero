<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\ThirdPartyMovements;

use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsEntry;
use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsResult;
use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ThirdPartyMovementsSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_line_under_the_two_title_rows_with_no_totals(): void
    {
        $entry = new ThirdPartyMovementsEntry('2026-03-10', '5', 'Recibo', '2', '2', '01', '111005001', 'BANCO UNO', '1001', 'ANA PEREZ', 'Abono', 300.0, 250.0, 0.0, 45703413.38499999);
        $movements = new ThirdPartyMovementsResult('1001', 'ANA PEREZ', 300.0, [$entry], 250.0, 0.0, 550.0);

        $sheet = (new ThirdPartyMovementsSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $movements, '2026-03-01 - 2026-03-31'))->build()->getActiveSheet();

        $this->assertSame(['MUNICIPIO - 800123-1', 'MOVIMIENTOS CONTABLES - Periodo: 2026-03-01 - 2026-03-31'], [$sheet->getCell('A1')->getValue(), $sheet->getCell('A2')->getValue()]);
        $this->assertSame(
            ['FECHA', 'TIPO COMPROBANTE', 'NO COMPROBANTE', 'CC', 'CUENTA', 'NOMBRE CUENTA', 'TERCERO', 'NOMBRE TERCERO', 'DETALLE', 'SALDO ANTERIOR', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'],
            $sheet->rangeToArray('A3:M3', null, false, false)[0],
        );
        $this->assertSame(['2026-03-10', 'Recibo', '2', '01', '111005001', 'BANCO UNO', 'ANA PEREZ', '', 'Abono', 300.0, 250.0, 0.0, 45703413.385], $sheet->rangeToArray('A4:M4', null, false, false)[0]);
        $this->assertSame(4, $sheet->getHighestRow());
        $this->assertSame('AUXILIAR TERCERO', $sheet->getTitle());
    }

    public function test_an_empty_report_has_only_the_headings(): void
    {
        $movements = new ThirdPartyMovementsResult('1001', '', 0.0, [], 0.0, 0.0, 0.0);

        $sheet = (new ThirdPartyMovementsSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $movements, '2026-03-01 - 2026-03-31'))->build()->getActiveSheet();

        $this->assertSame(3, $sheet->getHighestRow());
    }
}
