<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\PlanillaAportes;

use Modules\GestionHumana\PlanillaAportes\ComparacionOperador;
use PHPUnit\Framework\TestCase;

final class ComparacionOperadorTest extends TestCase
{
    public function test_junta_los_pagos_de_la_persona_y_dice_en_que_difiere(): void
    {
        $filas = [$this->fila([]), $this->fila(['tipo_pago' => '05', 'nombre' => 'AUXILIO DE TRANSPORTE', 'valor_salud_empresa' => 0, 'valor_salud_empleado' => 0, 'valor_pension_empresa' => 0, 'valor_pension_empleado' => 0, 'valor_aporte_ccf' => 1000])];

        [$una] = ComparacionOperador::de($filas, [$this->hoja(['cajacf' => 121_000, 'total_health' => 375_100])]);

        // Los días del auxilio son los mismos del sueldo.
        $this->assertSame([ComparacionOperador::DISTINTO, ['salud'], 'Sueldo'], [$una['estado'], $una['diferencias'], $una['novedad']]);
        $this->assertEquals([30, 375_000, 121_000], [$una['planilla']['dias'], $una['planilla']['salud'], $una['planilla']['ccf']]);
    }

    public function test_compara_aparte_las_vacaciones_y_las_incapacidades(): void
    {
        $filas = [$this->fila(['dias' => 20]), $this->fila(['dias' => 6, 'nombre' => 'VACACIONES - SUELDO PERSONAL DE NOMINA']), $this->fila(['dias' => 4, 'nombre' => 'INCAPACIDADES - SUELDO PERSONAL DE NOMINA'])];
        $archivo = [$this->hoja(['days' => 20]), $this->hoja(['days' => '6', 'is_vacation' => 1]), $this->hoja(['days' => 4, 'is_sick_leave' => true])];

        $this->assertSame([['Sueldo', 'igual'], ['Vacaciones', 'igual'], ['Incapacidad', 'igual']], array_map(static fn (array $una): array => [$una['novedad'], $una['estado']], ComparacionOperador::de($filas, $archivo)));
    }

    public function test_dice_quien_esta_en_un_solo_lado_y_lo_pone_primero(): void
    {
        $filas = [$this->fila([]), $this->fila(['documento' => '20', 'nombre_tercero' => 'LUIS']), $this->fila(['documento' => '30'] + array_fill_keys(['valor_salud_empresa', 'valor_salud_empleado', 'valor_pension_empresa', 'valor_pension_empleado', 'valor_aporte_ccf'], 0))];

        $comparadas = ComparacionOperador::de($filas, [$this->hoja([]), $this->hoja(['identification_number' => 40])]);

        // El 30 no tiene aportes ni está en el archivo.
        $this->assertSame([['20', ComparacionOperador::SOLO_PLANILLA], ['40', ComparacionOperador::SOLO_OPERADOR], ['10', ComparacionOperador::IGUAL]], array_map(static fn (array $una): array => [$una['documento'], $una['estado']], $comparadas));
    }

    /** @param  array<string, mixed>  $cambios */
    private function fila(array $cambios): array
    {
        return [...[
            'documento' => '10', 'nombre_tercero' => 'ANA', 'tipo_pago' => '01', 'nombre' => 'SUELDO PERSONAL DE NOMINA', 'dias' => 30, 'valor_salud_empresa' => 255_000, 'valor_salud_empleado' => 120_000,
            'valor_pension_empresa' => 360_000, 'valor_pension_empleado' => 120_000, 'valor_fondo' => 0, 'valor_aporte_ccf' => 120_000, 'valor_aporte_sena' => 0, 'valor_aporte_icbf' => 0, 'valor_aporte_inst' => 0, 'valor_aporte_esap' => 0,
        ], ...$cambios];
    }

    /** @param  array<string, mixed>  $cambios */
    private function hoja(array $cambios): array
    {
        return [...['identification_number' => '10', 'is_vacation' => 0, 'is_sick_leave' => 0, 'days' => 30, 'total_health' => '375000', 'total_pension' => 480_000, 'solidarity_fund' => 0, 'cajacf' => 120_000, 'sena' => 0, 'icbf' => 0, 'technical_institutes' => 0, 'esap' => 0], ...$cambios];
    }
}
