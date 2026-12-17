<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroDiario;

use Modules\Contabilidad\LibroDiario\GeneralJournalCriteria;
use Modules\Contabilidad\LibroDiario\GeneralJournalEntry;
use Modules\Contabilidad\LibroDiario\GeneralJournalOrder;
use Modules\Contabilidad\LibroDiario\GeneralJournalResult;
use Modules\Contabilidad\LibroDiario\GeneralJournalSpreadsheet;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class GeneralJournalSpreadsheetTest extends TestCase
{
    public function test_by_date_it_bands_each_date_with_the_running_totals_between_them(): void
    {
        $sheet = (new GeneralJournalSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->journal(), new GeneralJournalCriteria(2026, 3), 'MARZO', 'Fecha', '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('LIBRO DIARIO', $sheet->getCell('B3')->getValue());
        $this->assertSame('Periodo: MARZO 2026   ·   Ordenado por: Fecha   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'Número comprobante', 'Cuenta', 'Nombre cuenta', 'CC', 'Tercero', 'Nombre tercero', 'Detalle', 'Débitos', 'Créditos'],
            $sheet->rangeToArray('A6:K6', null, false, false)[0],
        );
        $this->assertSame('10/03/2026', $sheet->getCell('A7')->getValue());
        $this->assertSame(['111005001', 250.0], [$sheet->getCell('D8')->getValue(), $sheet->getCell('J8')->getValue()]);
        $this->assertSame(['Acumulado', 250.0, 0.0], [$sheet->getCell('A9')->getValue(), $sheet->getCell('J9')->getValue(), $sheet->getCell('K9')->getValue()]);
        $this->assertSame('11/03/2026', $sheet->getCell('A10')->getValue());
        $this->assertSame('11/03/2026', $sheet->getCell('A11')->getFormattedValue());
        $this->assertSame(['TOTAL 2 LÍNEAS', 250.0, 250.0], [$sheet->getCell('A12')->getValue(), $sheet->getCell('J12')->getValue(), $sheet->getCell('K12')->getValue()]);
    }

    public function test_other_orders_have_no_running_totals(): void
    {
        $criteria = new GeneralJournalCriteria(2026, 3, GeneralJournalOrder::ByVoucher, true);

        $this->assertFalse(GeneralJournalSpreadsheet::showsRunningTotal($criteria, 1, $this->journal()->entries[1]));
        $this->assertSame('Periodo: MARZO 2026   ·   Ordenado por: Comprobantes   ·   Resumido', GeneralJournalSpreadsheet::filterLabel($criteria, 'MARZO', 'Comprobantes'));
    }

    private function journal(): GeneralJournalResult
    {
        return new GeneralJournalResult([
            new GeneralJournalEntry(true, '2026-03-10', '2026-03-10', '5', 'Recibo', '2', '2', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', 250.0, 0.0),
            new GeneralJournalEntry(true, '2026-03-11', '2026-03-11', '6', 'Egreso', '3', '1', '240101001', 'PROVEEDORES', '01', '2002', 'EMPRESA', 'Pago', 0.0, 250.0, 250.0, 0.0),
        ], 250.0, 250.0);
    }
}
