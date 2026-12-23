<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;
use Modules\Tesoreria\BienesServicios\LiquidacionSpreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class LiquidacionSpreadsheetTest extends TestCase
{
    public function test_it_heads_the_sheet_with_the_entity_the_title_and_the_period(): void
    {
        $sheet = $this->sheet(new LiquidacionSearch('', '', '2026-01-01', '2026-12-11'));

        $this->assertSame('MUNICIPIO', $sheet->getCell('B1')->getValue());
        $this->assertSame('NIT 800123-1', $sheet->getCell('B2')->getValue());
        $this->assertSame('LIQUIDACIÓN BIENES Y SERVICIOS', $sheet->getCell('B3')->getValue());
        $this->assertSame('Del 01/01/2026 al 11/12/2026   ·   Generado el 11/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Código', 'Fecha', 'Documento', 'Contribuyente', 'Concepto', 'Valor', 'IVA', 'Total', 'Retenciones', 'N° recaudo', 'Estado'],
            $sheet->rangeToArray('A6:K6')[0],
        );
        $this->assertSame('D0FAE5', $sheet->getStyle('A6')->getFill()->getStartColor()->getRGB());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('A6:K8', $sheet->getAutoFilter()->getRange());
    }

    public function test_the_number_the_receipt_and_the_text_replace_the_period_in_the_heading(): void
    {
        $label = fn (array $input): string => LiquidacionSearch::fromInput($input + ['fecha_inicial' => '2026-01-01'])->allPages()->label();

        $this->assertSame('Liquidación: 12', $label(['numero' => '12', 'texto' => 'NUBE']));
        $this->assertSame('Buscar: NUBE   ·   Estado: Recaudada', $label(['texto' => 'NUBE', 'estado' => 'P']));
        $this->assertSame('Recaudo: 5   ·   Total: 1,690.00', $label(['recaudo' => '5', 'valor' => '1690']));
    }

    public function test_each_settlement_is_a_row_with_real_dates_and_amounts(): void
    {
        $sheet = $this->sheet();

        $this->assertSame(
            ['3', '20/03/2026', '800', 'LUIS GOMEZ', 'NUBE', '10.00', '0.00', '10.00', '0.00', null, 'Anulada'],
            $sheet->rangeToArray('A7:K7', null, false, true)[0],
        );
        $this->assertSame(
            ['2', '05/03/2026', '900', 'ANA PEREZ', 'VENTA SOFTWARE', '1,500.00', '190.00', '1,690.00', '20.00', '5', 'Recaudada'],
            $sheet->rangeToArray('A8:K8', null, false, true)[0],
        );
        $this->assertSame('64748B', $sheet->getStyle('A7')->getFont()->getColor()->getRGB());
        $this->assertSame('1E293B', $sheet->getStyle('A8')->getFont()->getColor()->getRGB());
    }

    public function test_the_totals_add_only_the_active_settlements(): void
    {
        $sheet = $this->sheet();

        $this->assertSame('TOTAL 1 LIQUIDACIÓN ACTIVA', $sheet->getCell('A9')->getValue());
        $this->assertSame([1500.0, 190.0, 1690.0, 20.0], array_map(
            fn (string $cell): float => (float) $sheet->getCell($cell)->getCalculatedValue(),
            ['F9', 'G9', 'H9', 'I9'],
        ));
        $this->assertSame('1 liquidación anulada, fuera de los totales', $sheet->getCell('A10')->getValue());
    }

    public function test_without_settlements_the_totals_are_zero(): void
    {
        $sheet = (new LiquidacionSpreadsheet(new Issuer('M', '1'), new LiquidacionSearch('', '', '2026-01-01', '2026-01-31'), [], ''))->build()->getActiveSheet();

        $this->assertSame('TOTAL 0 LIQUIDACIONES ACTIVAS', $sheet->getCell('A7')->getValue());
        $this->assertSame(0.0, $sheet->getCell('H7')->getValue());
        $this->assertNull($sheet->getCell('A8')->getValue());
    }

    private function sheet(?LiquidacionSearch $search = null): Worksheet
    {
        $rows = [
            ['number' => '3', 'third_party' => '800', 'third_party_name' => 'LUIS GOMEZ', 'date' => '2026-03-20', 'concept' => 'NUBE', 'value' => 10.0, 'vat' => 0.0, 'total' => 10.0, 'withholdings' => 0.0, 'receipt' => '0', 'status' => 'N', 'status_label' => 'Anulada'],
            ['number' => '2', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'date' => '2026-03-05', 'concept' => 'VENTA SOFTWARE', 'value' => 1500.0, 'vat' => 190.0, 'total' => 1690.0, 'withholdings' => 20.0, 'receipt' => '5', 'status' => 'S', 'status_label' => 'Recaudada'],
        ];

        return (new LiquidacionSpreadsheet(
            new Issuer('MUNICIPIO', '800123-1'),
            $search ?? new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'),
            $rows,
            '11/12/2026 10:30',
        ))->build()->getActiveSheet();
    }
}
