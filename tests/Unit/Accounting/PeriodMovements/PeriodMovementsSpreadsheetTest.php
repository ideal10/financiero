<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\PeriodMovements;

use App\Accounting\PeriodMovements\PeriodMovementsEntry;
use App\Accounting\PeriodMovements\PeriodMovementsResult;
use App\Accounting\PeriodMovements\PeriodMovementsSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class PeriodMovementsSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_line_under_the_legacy_headings_with_no_totals(): void
    {
        $entry = new PeriodMovementsEntry(true, '2026-03-10', '5', 'Recibo', '2', '2', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', 250.5, 0.0);
        $movements = new PeriodMovementsResult([$entry], 250.5, 0.0);

        $sheet = (new PeriodMovementsSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $movements, '01/03/2026 - 31/03/2026'))->build()->getActiveSheet();

        $this->assertSame(['MUNICIPIO - 800123-1', 'MOVIMIENTOS CONTABLES - Periodo: 01/03/2026 - 31/03/2026'], [$sheet->getCell('A1')->getValue(), $sheet->getCell('A2')->getValue()]);
        $this->assertSame(
            ['FECHA', 'TIPO COMPROBANTE', 'NO COMPROBANTE', 'CC', 'CUENTA', 'NOMBRE CUENTA', 'TERCERO', 'NOMBRE TERCERO', 'DETALLE', 'DEBITOS', 'CREDITOS'],
            $sheet->rangeToArray('A3:K3', null, false, false)[0],
        );
        // As in the legacy export, the account sits under CC, its name under CUENTA and the cost center under NOMBRE CUENTA.
        $this->assertSame(['2026-03-10', 'Recibo', '2', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', 250.5, 0.0], $sheet->rangeToArray('A4:K4', null, false, false)[0]);
        $this->assertSame(4, $sheet->getHighestRow());
    }

    public function test_an_empty_report_has_only_the_headings(): void
    {
        $sheet = (new PeriodMovementsSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), new PeriodMovementsResult([], 0.0, 0.0), ''))->build()->getActiveSheet();

        $this->assertSame(3, $sheet->getHighestRow());
    }
}
