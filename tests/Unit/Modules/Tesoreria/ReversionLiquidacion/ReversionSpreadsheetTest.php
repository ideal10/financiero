<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use App\Pdf\Issuer;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSpreadsheet;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReversionSpreadsheetTest extends TestCase
{
    public function test_each_reversal_is_a_row_and_the_total_adds_them_up(): void
    {
        $row = ['number' => 7, 'date' => '2026-03-01', 'third_party' => '0900', 'third_party_name' => 'ANA PEREZ', 'value' => 1000.5, 'concept' => 'MATRICULAS', 'reversal_date' => '2026-03-10', 'reversal_concept' => '=POR ERROR'];
        $sheet = $this->build(TipoLiquidacion::IngresosInternos, [$row, ['number' => 5, 'value' => 10.0] + $row]);

        $this->assertSame(['Liquidación', 'Fecha liquidación', 'Fecha reversión', 'Concepto reversión', 'Concepto liquidación', 'Documento', 'Tercero', 'Valor'], $sheet->rangeToArray('A6:H6', null, false, false)[0]);
        // El motivo que empieza por "=" sale como texto, no como fórmula.
        $this->assertSame(['7', '01/03/2026', '10/03/2026', '=POR ERROR', 'MATRICULAS', '0900', 'ANA PEREZ', '1,000.50'], $sheet->rangeToArray('A7:H7', null, true, true)[0]);
        $this->assertSame(['TOTAL 2 REVERSIONES', 1010.5], [$sheet->getCell('A9')->getValue(), $sheet->getCell('H9')->getValue()]);
    }

    /**
     * @return list<array{TipoLiquidacion, string}>
     */
    public static function types(): array
    {
        return [
            [TipoLiquidacion::IngresosInternos, 'reversiones_ingresos_internos.xlsx'],
            [TipoLiquidacion::OtrosTributos, 'reversiones_otros_tributos.xlsx'],
            [TipoLiquidacion::RecaudoTransferencia, 'reversiones_recaudo_transferencia.xlsx'],
        ];
    }

    #[DataProvider('types')]
    public function test_every_type_heads_its_sheet_and_names_its_file(TipoLiquidacion $type, string $fileName): void
    {
        $sheet = $this->build($type, []);

        $this->assertSame(mb_strtoupper($type->title()), $sheet->getCell('B3')->getValue());
        $this->assertSame('TOTAL 0 REVERSIONES', $sheet->getCell('A7')->getValue());
        $this->assertSame($fileName, ReversionSpreadsheet::fileName($type));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function build(TipoLiquidacion $type, array $rows): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        return (new ReversionSpreadsheet(new Issuer('MUNICIPIO', '1'), $type, new ReversionSearch(), $rows, '12/12/2026 10:30'))->build()->getActiveSheet();
    }
}
