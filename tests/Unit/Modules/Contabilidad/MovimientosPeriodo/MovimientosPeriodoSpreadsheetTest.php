<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\MovimientosPeriodo;

use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCriteria;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoEntry;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoResult;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoSpreadsheet;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\TestCase;

final class MovimientosPeriodoSpreadsheetTest extends TestCase
{
    public function test_the_excel_lists_each_voucher_with_its_lines_under_matching_headings(): void
    {
        $movements = new MovimientosPeriodoResult([
            new MovimientosPeriodoEntry(true, '2026-03-10', '5', 'Recibo', '2', '0002', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', 250.5, 0.0),
            new MovimientosPeriodoEntry(false, '2026-03-10', '5', 'Recibo', '2', '0002', '410505', 'INGRESOS', '01', '1001', 'ANA PEREZ', 'Abono', 0.0, 250.5),
        ], 250.5, 250.5);

        $sheet = (new MovimientosPeriodoSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $movements, new MovimientosPeriodoCriteria('2026-03-01', '2026-03-31', '5'), 'Recibo', '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('MOVIMIENTOS POR PERIODO', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Tipo de comprobante: Recibo   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Fecha', 'Tipo comprobante', 'Número comprobante', 'Cuenta', 'Nombre cuenta', 'CC', 'Tercero', 'Nombre tercero', 'Detalle', 'Débitos', 'Créditos'],
            $sheet->rangeToArray('A6:K6', null, false, false)[0],
        );
        $this->assertSame('10/03/2026', $sheet->getCell('A7')->getFormattedValue());
        $this->assertSame('Recibo', $sheet->getCell('B7')->getValue());
        $this->assertSame('0002', $sheet->getCell('C7')->getValue());
        $this->assertSame(
            ['10/03/2026', 'Recibo', '0002', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono', '250.50', '0.00'],
            $sheet->rangeToArray('A8:K8', null, true, true)[0],
        );
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D8')->getDataType());
        $this->assertSame('TOTAL 2 MOVIMIENTOS', $sheet->getCell('A10')->getValue());
        $this->assertSame([250.5, 250.5], [$sheet->getCell('J10')->getValue(), $sheet->getCell('K10')->getValue()]);
    }

    public function test_an_empty_report_keeps_its_heading_and_totals(): void
    {
        $sheet = (new MovimientosPeriodoSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), new MovimientosPeriodoResult([], 0.0, 0.0), new MovimientosPeriodoCriteria('2026-03-01', '2026-03-31'), '', '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertStringContainsString('Tipo de comprobante: Todos', (string) $sheet->getCell('B4')->getValue());
        $this->assertSame('TOTAL 0 MOVIMIENTOS', $sheet->getCell('A7')->getValue());
    }
}
