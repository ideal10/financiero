<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use App\Pdf\Issuer;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaFilters;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaListed;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaSpreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaSpreadsheetTest extends TestCase
{
    public function test_each_settlement_is_a_row_in_the_columns_of_buscar_and_the_live_ones_are_totaled(): void
    {
        $sheet = $this->sheet(new LiquidacionTransferenciaFilters('2026-03-01', '2026-03-31'), [
            new LiquidacionTransferenciaListed(10, 'APORTES DE MARZO', '892', 'DEPARTAMENTO DEL META', '01/03/2026', 'CSF', 1000.5, 'S', null),
            new LiquidacionTransferenciaListed(11, 'RECAUDO SSF', '1007', 'ANA PEREZ', '02/03/2026', 'SSF', 500.0, 'S', 4),
            new LiquidacionTransferenciaListed(12, 'ANULADA', '892', 'DEPARTAMENTO DEL META', '03/03/2026', 'CSF', 300.0, 'N', null),
            new LiquidacionTransferenciaListed(13, 'REVERSADA', '892', 'DEPARTAMENTO DEL META', '04/03/2026', 'CSF', 400.0, 'R', null),
        ]);

        $this->assertSame('LIQUIDACIÓN DE RECAUDO DE TRANSFERENCIA', mb_strtoupper((string) $sheet->getCell('B3')->getValue()));
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Código', 'Concepto', 'CC/NIT', 'Nombre', 'Fecha', 'Medio de pago', 'Total', 'Estado'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['10', 'APORTES DE MARZO', '892', 'DEPARTAMENTO DEL META', '01/03/2026', 'CSF', '1,000.50', 'ACTIVO'], $sheet->rangeToArray('A7:H7', null, false, true)[0]);
        // A settlement an active collection collects reads as paid.
        $this->assertSame('PAGADO', $sheet->getCell('H8')->getValue());
        $this->assertSame('ANULADO', $sheet->getCell('H9')->getValue());
        // Fix: a reversed settlement reads "Reversado" (the legacy listing said "Anulado").
        $this->assertSame('REVERSADO', $sheet->getCell('H10')->getValue());
        $this->assertSame('TOTAL 4 LIQUIDACIONES (VIGENTES)', $sheet->getCell('A11')->getValue());
        $this->assertSame(1500.5, (float) $sheet->getCell('G11')->getValue());
    }

    public function test_the_heading_says_when_there_are_no_filters(): void
    {
        $this->assertSame('Sin filtros   ·   Generado el 12/12/2026 10:30', $this->sheet(new LiquidacionTransferenciaFilters(), [])->getCell('B4')->getValue());
    }

    /**
     * @param  list<LiquidacionTransferenciaListed>  $rows
     */
    private function sheet(LiquidacionTransferenciaFilters $filters, array $rows): Worksheet
    {
        return (new LiquidacionTransferenciaSpreadsheet(new Issuer('Municipio', '1'), $filters, $rows, '12/12/2026 10:30'))->build()->getActiveSheet();
    }
}
