<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use App\Pdf\Issuer;
use Modules\Tesoreria\IngresosInternos\RecaudoSearch;
use Modules\Tesoreria\IngresosInternos\RecaudoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class RecaudoSpreadsheetTest extends TestCase
{
    public function test_each_collection_is_a_row_and_the_total_is_the_one_of_the_active_ones(): void
    {
        $row = ['number' => 7, 'date' => '2026-03-01', 'settlement' => 10, 'concept' => 'ARRIENDO', 'third_party' => '0892', 'third_party_name' => 'META', 'payment' => 'CSF', 'value' => 1000.5, 'status' => 'S', 'status_label' => 'Activo'];
        $found = ['rows' => [$row, ['number' => 6, 'status' => 'N', 'status_label' => 'Anulado'] + $row], 'total' => 2, 'amount' => 1000.5];
        $search = RecaudoSearch::fromInput(['fecha_inicial' => '2026-03-01', 'estado' => 'S']);

        $sheet = (new RecaudoSpreadsheet(new Issuer('Municipio', '1'), $search, $found, '23/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame('Estado: Activo   ·   Desde 01/03/2026   ·   Generado el 23/12/2026 10:30', $sheet->getCell('B4')->getValue());
        $this->assertSame(['Número', 'Fecha', 'Liquidación', 'Concepto', 'CC/NIT', 'Tercero', 'Medio de pago', 'Valor', 'Estado'], $sheet->rangeToArray('A6:I6', null, false, false)[0]);
        $this->assertSame(['7', '01/03/2026', '10', 'ARRIENDO', '0892', 'META', 'CSF', '1,000.50', 'ACTIVO'], $sheet->rangeToArray('A7:I7', null, false, true)[0]);
        $this->assertSame('TOTAL 2 RECAUDOS (ACTIVOS)', $sheet->getCell('A9')->getValue());
        $this->assertSame(1000.5, (float) $sheet->getCell('H9')->getValue());
    }

    public function test_the_label_says_which_filters_were_applied(): void
    {
        $this->assertSame('Sin filtros', RecaudoSearch::fromInput(['estado' => 'X', 'fecha_inicial' => 'ayer'])->label());
        // Con texto, las fechas no se aplican y no se nombran.
        $this->assertSame('Buscar: meta', RecaudoSearch::fromInput(['texto' => ' meta ', 'fecha_final' => '2026-03-01'])->label());
        $this->assertSame('Liquidación: 12   ·   Cuenta: 111005   ·   Valor: 100.00', RecaudoSearch::fromInput(['liquidacion' => '12', 'cuenta' => '111005', 'valor' => '100', 'fecha_final' => '2026-03-01'])->allPages()->label());
        $this->assertNull(RecaudoSearch::fromInput(['por_pagina' => '50', 'pagina' => '3'])->allPages()->perPage);
    }
}
