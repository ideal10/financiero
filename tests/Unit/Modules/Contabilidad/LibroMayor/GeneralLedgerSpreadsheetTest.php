<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\LibroMayor\GeneralLedgerCriteria;
use Modules\Contabilidad\LibroMayor\GeneralLedgerLine;
use Modules\Contabilidad\LibroMayor\GeneralLedgerResult;
use Modules\Contabilidad\LibroMayor\GeneralLedgerSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class GeneralLedgerSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_account_with_the_parents_in_bold_and_the_totals(): void
    {
        $sheet = (new GeneralLedgerSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->ledger(), new GeneralLedgerCriteria(5, 2026, 3, '01'), 'MARZO', 'Central', '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('LIBRO MAYOR Y BALANCES', $sheet->getCell('B3')->getValue());
        $this->assertSame('Periodo: MARZO 2026   ·   Nivel: 5   ·   Centro de costo: 01 - Central   ·   Opciones: Ninguna   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Cuenta', 'Nombre cuenta', 'Saldo anterior débito', 'Saldo anterior crédito', 'Débitos', 'Créditos', 'Saldo final débito', 'Saldo final crédito'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertTrue($sheet->getStyle('A7')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('A8')->getFont()->getBold());
        $this->assertSame([1700.5, 0.0], [$sheet->getCell('H9')->getValue(), $sheet->getCell('G9')->getValue()]);
        $this->assertSame('TOTALES', $sheet->getCell('A10')->getValue());
        $this->assertSame([1300.0, 1700.5], [$sheet->getCell('C10')->getValue(), $sheet->getCell('H10')->getValue()]);
    }

    public function test_the_labels_name_the_consolidated_report_and_its_options(): void
    {
        $criteria = new GeneralLedgerCriteria(5, 2026, 3, '01', consolidated: true, includeClosing: true);

        $this->assertSame('Todos (consolidado)', GeneralLedgerSpreadsheet::costCenterLabel($criteria, 'Central'));
        $this->assertSame('Consolidado, Con cierre', GeneralLedgerSpreadsheet::optionsLabel($criteria));
        $this->assertSame('Todos', GeneralLedgerSpreadsheet::costCenterLabel(new GeneralLedgerCriteria(5, 2026, 3), ''));
    }

    private function ledger(): GeneralLedgerResult
    {
        return GeneralLedgerResult::fromLines([
            new GeneralLedgerLine('11', 'EFECTIVO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0, false),
            new GeneralLedgerLine('111005001', 'BANCO UNO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0, true),
            new GeneralLedgerLine('410507001', 'PREDIAL', 0.0, 1300.5, 0.0, 400.0, 0.0, 1700.5, true),
        ]);
    }
}
