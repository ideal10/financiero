<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use Modules\Tesoreria\BienesServicios\IngresoSearch;
use Modules\Tesoreria\BienesServicios\IngresoSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class IngresoSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_filters(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('MUNICIPIO', $sheet->getCell('B1')->getValue());
        $this->assertSame('RECAUDOS DE BIENES Y SERVICIOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/03/2026 al 31/03/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Número', 'Fecha', 'Liquidación', 'Concepto', 'CC/NIT', 'Contribuyente', 'Cuenta', 'Valor sin IVA', 'Retenciones', 'IVA', 'Neto', 'Estado'],
            $sheet->rangeToArray('A6:L6', null, false, false)[0],
        );
    }

    public function test_each_receipt_is_a_row_and_the_annulled_ones_are_grey(): void
    {
        $sheet = $this->sheet();

        $this->assertSame(
            ['5', '20/03/2026', '31', 'VENTA SOFTWARE', '0900', 'ANA PEREZ', '111005', '1,000.00', '20.00', '190.00', '1,170.00', 'ACTIVO'],
            $sheet->rangeToArray('A7:L7', null, false, true)[0],
        );
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('B7')->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E7')->getDataType());
        $this->assertSame('64748B', $sheet->getStyle('A8')->getFont()->getColor()->getRGB());
        $this->assertSame('1E293B', $sheet->getStyle('A7')->getFont()->getColor()->getRGB());
    }

    public function test_the_total_leaves_out_the_annulled_receipts(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('TOTAL 1 RECAUDO ACTIVO', $sheet->getCell('A9')->getValue());
        $this->assertSame([1000.0, 20.0, 190.0, 1170.0], array_map(static fn (string $column): float => $sheet->getCell($column.'9')->getValue(), ['H', 'I', 'J', 'K']));
    }

    public function test_without_receipts_the_total_is_zero(): void
    {
        $sheet = (new IngresoSpreadsheet(new Issuer('M', '1'), new IngresoSearch(), [], ''))->build()->getActiveSheet();

        $this->assertSame('TOTAL 0 RECAUDOS ACTIVOS', $sheet->getCell('A7')->getValue());
        $this->assertSame(0.0, $sheet->getCell('K7')->getValue());
    }

    private function sheet(): Worksheet
    {
        $row = ['number' => 5, 'settlement' => '31', 'date' => '2026-03-20', 'concept' => 'VENTA SOFTWARE', 'third_party' => '0900', 'third_party_name' => 'ANA PEREZ', 'account' => '111005', 'value' => 1000.0, 'withheld' => 20.0, 'vat_total' => 190.0, 'net_value' => 1170.0, 'status' => 'S', 'status_label' => 'Activo'];

        return (new IngresoSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            new IngresoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'),
            [$row, ['number' => 4, 'status' => 'N', 'status_label' => 'Anulado'] + $row],
            '12/12/2026 10:30',
        ))->build()->getActiveSheet();
    }
}
