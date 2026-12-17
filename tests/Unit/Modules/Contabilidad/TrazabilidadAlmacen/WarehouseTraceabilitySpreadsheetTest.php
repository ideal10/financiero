<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TrazabilidadAlmacen;

use Modules\Contabilidad\TrazabilidadAlmacen\StockPurchaseTrace;
use Modules\Contabilidad\TrazabilidadAlmacen\StockPurchaseTraceSpreadsheet;
use Modules\Contabilidad\TrazabilidadAlmacen\TracedDocument;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseEntryDestination;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseEntryTrace;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseEntryTraceSpreadsheet;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseTraceabilityCriteria;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class WarehouseTraceabilitySpreadsheetTest extends TestCase
{
    public function test_the_stock_excel_puts_the_orders_and_entries_side_by_side_under_their_filing_with_their_totals(): void
    {
        $trace = new StockPurchaseTrace(
            '3',
            '2026-03-02',
            '30',
            1500.0,
            [new TracedDocument('8', '2026-03-05', 200.0), new TracedDocument('9', '2026-03-06', 300.0)],
            500.0,
            [new TracedDocument('11', '2026-03-10', 400.0)],
            400.0,
        );

        $sheet = (new StockPurchaseTraceSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->criteria(), [$trace], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('TRAZABILIDAD DOCUMENTOS RADICADOS STOCK DE ALMACÉN', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 31/03/2026   ·   Generado el 12/12/2026 09:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Radicado', 'Fecha', 'RP', 'Valor RP', 'Orden de pago', 'Fecha orden', 'Valor orden', 'Entrada', 'Fecha entrada', 'Valor entrada'], $sheet->rangeToArray('A6:J6', null, false, false)[0]);
        $this->assertSame(['3', '02/03/2026', '30', 1500.0, '8', '05/03/2026', 200.0, '11', '10/03/2026', 400.0], $this->rowValues($sheet, 7, 'J'));
        $this->assertSame([null, null, null, null, '9', '06/03/2026', 300.0, null, null, null], $this->rowValues($sheet, 8, 'J'));
        $this->assertSame([null, null, null, null, 'TOTAL', null, 500.0, 'TOTAL', null, 400.0], $this->rowValues($sheet, 9, 'J'));
        $this->assertSame(['TOTAL', 1500.0], [$sheet->getCell('A10')->getValue(), $sheet->getCell('D10')->getValue()]);
    }

    public function test_the_stock_excel_repeats_the_lists_as_the_screen_does(): void
    {
        $trace = new StockPurchaseTrace('3', '2026-03-02', '30', 100.0, [new TracedDocument('8', '2026-03-05', 200.0)], 200.0, [], 0.0, repetitions: 2);

        $sheet = (new StockPurchaseTraceSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->criteria(), [$trace], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame(['8', 'TOTAL', '8', 'TOTAL', 'TOTAL'], [$sheet->getCell('E7')->getValue(), $sheet->getCell('E8')->getValue(), $sheet->getCell('E9')->getValue(), $sheet->getCell('E10')->getValue(), $sheet->getCell('A11')->getValue()]);
    }

    public function test_the_entries_excel_lists_each_entry_with_its_destinations_below_it(): void
    {
        $traces = [
            new WarehouseEntryTrace('11', '01', '2026-03-02', 150.5, '20', [new WarehouseEntryDestination('5', '2101', 'STOCK DE ALMACEN'), new WarehouseEntryDestination('5', '2102', 'CONSUMO')]),
            new WarehouseEntryTrace('12', '04', '2026-03-03', 10.0, null, []),
        ];

        $sheet = (new WarehouseEntryTraceSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->criteria(), $traces, '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('TRAZABILIDAD ENTRADAS ALMACÉN', $sheet->getCell('B3')->getValue());
        $this->assertSame(['Entrada', 'Tipo entrada', 'Fecha', 'RP', 'Valor entrada', 'Radicado', 'Cuenta', 'Destino compra'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        $this->assertSame(['11', '01', '02/03/2026', '20', 150.5, '5', '2101', 'STOCK DE ALMACEN'], $this->rowValues($sheet, 7, 'H'));
        $this->assertSame([null, null, null, null, null, '5', '2102', 'CONSUMO'], $this->rowValues($sheet, 8, 'H'));
        $this->assertSame(['12', '04', '03/03/2026', null, 10.0, null, null, null], $this->rowValues($sheet, 9, 'H'));
        $this->assertSame(['TOTAL', 160.5], [$sheet->getCell('A10')->getValue(), $sheet->getCell('E10')->getValue()]);
    }

    public function test_an_empty_report_keeps_its_heading_and_total(): void
    {
        $sheet = (new WarehouseEntryTraceSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->criteria(), [], '12/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('TOTAL', $sheet->getCell('A7')->getValue());
    }

    private function criteria(): WarehouseTraceabilityCriteria
    {
        return new WarehouseTraceabilityCriteria('2026-01-01', '2026-03-31');
    }

    /**
     * The cells of a row, dates as shown.
     *
     * @return list<mixed>
     */
    private function rowValues(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, string $last): array
    {
        $values = [];
        foreach (range('A', $last) as $column) {
            $cell = $sheet->getCell($column.$row);
            $value = $cell->getValue();
            $values[] = is_float($value) && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell) ? $cell->getFormattedValue() : $value;
        }

        return $values;
    }
}
