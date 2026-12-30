<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReporteLegalizaciones;

use App\Pdf\Issuer;
use Modules\Tesoreria\ReporteLegalizaciones\Comision;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesSearch;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesSpreadsheet;
use PHPUnit\Framework\TestCase;

final class ReporteLegalizacionesSpreadsheetTest extends TestCase
{
    public function test_each_commission_is_a_row_with_its_documents_and_the_totals(): void
    {
        $sheet = (new ReporteLegalizacionesSpreadsheet(new Issuer('Municipio', '1'), ReporteLegalizacionesSearch::fromInput(['estado' => 'PARCIAL', 'fecha_inicial' => '2026-01-01']), [
            new Comision(12, '2026-03-05', '900', 'ANA PEREZ', 'VIATICOS', 300.0, 100.0, 50.0, 150.0, 'PARCIAL', [['number' => 4, 'date' => '2026-03-06', 'value' => 100.0]], [['number' => 7, 'date' => '2026-03-07', 'value' => 20.0], ['number' => 9, 'date' => '2026-03-08', 'value' => 30.0]]),
            new Comision(10, '2026-03-01', '901', 'LUIS', 'OTRO', 200.0, 0.0, 0.0, 200.0, 'PENDIENTE'),
        ], '12/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('Estado: Con saldo   ·   Desde 01/01/2026   ·   Generado el 12/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['Obligación', 'Fecha', 'Documento', 'Beneficiario', 'Concepto', 'Valor neto', 'Legalizaciones', 'Legalizado', 'Devoluciones', 'Devuelto', 'Saldo', 'Estado'],
            $sheet->rangeToArray('A6:L6', null, false, false)[0],
        );
        $this->assertSame(['12', '05/03/2026', '900', 'ANA PEREZ', 'VIATICOS', '300.00', '4', '100.00', '7, 9', '50.00', '150.00', 'Con saldo'], $sheet->rangeToArray('A7:L7', null, false, true)[0]);
        $this->assertSame('TOTAL 2 COMISIONES', $sheet->getCell('A9')->getValue());
        $this->assertSame([500.0, 100.0, 50.0, 350.0], array_map(static fn (string $column): float => (float) $sheet->getCell($column.'9')->getValue(), ['F', 'H', 'J', 'K']));
    }

    public function test_the_label_leaves_out_what_the_search_ignores(): void
    {
        $label = static fn (array $input): string => ReporteLegalizacionesSearch::fromInput($input)->label();

        $this->assertSame('Obligación: 10', $label(['numero' => '10', 'texto' => 'x', 'fecha_inicial' => '2026-01-01']));
        $this->assertSame('Legalización: 3   ·   Devolución: 4', $label(['legalizacion' => '3', 'devolucion' => '4', 'fecha_final' => '2026-01-01']));
        $this->assertSame('Sin filtros', $label(['estado' => 'NO_EXISTE']));
    }
}
