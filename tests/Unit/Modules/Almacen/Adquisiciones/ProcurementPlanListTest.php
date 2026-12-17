<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\ProcurementPlanList;
use PHPUnit\Framework\TestCase;

final class ProcurementPlanListTest extends TestCase
{
    public function test_it_reads_the_screen_rows(): void
    {
        $list = ProcurementPlanList::fromScreen([
            ['codigo' => '12', 'descripcion' => 'Compra de papelería', 'fecha' => '2026-02-01', 'duracion_estimada' => '3', 'dias' => '15', 'nombre_modalidad' => 'CONTRATACION_MINIMA_CUANTIA', 'nombre_fuente' => 'Recursos propios', 'valor_estimado' => '1500000', 'valor_vigencia' => '1000000', 'contacto_respon' => ' DIANA DUQUE      SECRETARIA DE GOBIERNO ', 'codigos_unspsc' => '44121600-44122000'],
            ['codigo' => 13, 'fecha' => '01/03/2026', 'duracion_estimada' => 1, 'dias' => 1, 'valor_estimado' => 250000.5],
            'not a row',
        ]);

        $this->assertSame([
            ['code' => '12', 'description' => 'Compra de papelería', 'startDate' => '01/02/2026', 'duration' => '3 meses y 15 días', 'procurementMethod' => 'Contratación de mínima cuantía', 'fundingSource' => 'Recursos propios', 'estimatedValue' => 1500000.0, 'currentYearValue' => 1000000.0, 'responsible' => 'DIANA DUQUE SECRETARIA DE GOBIERNO', 'unspscCodes' => '44121600, 44122000'],
            ['code' => '13', 'description' => '', 'startDate' => '01/03/2026', 'duration' => '1 mes y 1 día', 'procurementMethod' => '', 'fundingSource' => '', 'estimatedValue' => 250000.5, 'currentYearValue' => 0.0, 'responsible' => '', 'unspscCodes' => ''],
        ], $list->rows);
        $this->assertSame(1750000.5, $list->estimatedTotal());
        $this->assertSame(1000000.0, $list->currentYearTotal());
    }

    public function test_it_lists_the_unspsc_codes_with_commas(): void
    {
        $this->assertSame('43211500, 43211507', ProcurementPlanList::unspscCodes('43211500-43211507-'));
        $this->assertSame('', ProcurementPlanList::unspscCodes(''));
    }

    public function test_it_spells_the_duration(): void
    {
        $this->assertSame('0 meses y 0 días', ProcurementPlanList::duration(0, 0));
        $this->assertSame('12 meses y 1 día', ProcurementPlanList::duration(12, 1));
    }
}
