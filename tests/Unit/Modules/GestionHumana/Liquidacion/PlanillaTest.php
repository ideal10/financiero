<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\Planilla;
use PHPUnit\Framework\TestCase;

final class PlanillaTest extends TestCase
{
    public function test_un_empleado_queda_una_vez_con_los_pagos_de_todas_sus_liquidaciones(): void
    {
        $persona = static fn (string $documento, int $novedad, string ...$tipos): array => ['documento' => $documento, 'vigencia' => '2026', 'mes' => '5', 'novedad_id' => $novedad, 'novedades' => array_map(static fn (string $tipo): array => ['tipo' => $tipo], $tipos)];

        $empleados = Planilla::unir([188 => [$persona('10', 1, '01', '04'), $persona('20', 1, '01')], 190 => [$persona('10', 2, '07')]]);

        $this->assertSame(['10', '20'], array_column($empleados, 'documento'));
        $this->assertSame([[188, 190], [188]], array_column($empleados, 'liquidaciones_id'));
        $this->assertSame([['tipo' => '01', 'liquidacion_id' => 188], ['tipo' => '04', 'liquidacion_id' => 188], ['tipo' => '07', 'liquidacion_id' => 190]], $empleados[0]['novedades']);
    }

    public function test_la_entidad_paga_lo_que_falta_despues_de_lo_descontado_al_empleado(): void
    {
        [$sueldo] = Planilla::filas([$this->renglon([])], $this->pagado(163_500, 163_600, 40_900));

        $this->assertEquals([163_500, 347_500, 511_000], [$sueldo['valor_salud_empleado'], $sueldo['valor_salud_empresa'], $sueldo['valor_total_salud']]);
        $this->assertEquals([163_600, 490_500, 40_900, 695_000], [$sueldo['valor_pension_empleado'], $sueldo['valor_pension_empresa'], $sueldo['valor_fondo'], $sueldo['valor_total_pension']]);
        $this->assertEquals([1_305_800, 368_000, 1_673_800], [$sueldo['valor_neto'], $sueldo['valor_empleado'], $sueldo['resultado']]);
    }

    /** Antes sumaba los aportes pero dejaba la base de la primera liquidación y lo descontado en ella. */
    public function test_el_mismo_pago_en_dos_liquidaciones_suma_tambien_la_base(): void
    {
        [$pago] = Planilla::filas([$this->renglon([]), $this->renglon(['liquidacion_id' => 2])], $this->pagado(100_000, 100_000, 0));

        $this->assertEquals([8_175_262, 8_175_262, 200_000, 822_000], [$pago['valor_ibc'], $pago['valor_ibc_para'], $pago['valor_salud_empleado'], $pago['valor_salud_empresa']]);
    }

    /** Antes tomaba dos veces lo descontado en el primer cargo, y la entidad pagaba la diferencia. */
    public function test_lo_descontado_a_quien_ascendio_se_cuenta_una_vez(): void
    {
        [$pago] = Planilla::filas([$this->renglon(['dias' => 21, 'salario' => 2_640_939]), $this->renglon(['dias' => 9])], $this->pagado(123_100, 123_100, 0));

        $this->assertEquals([123_100, 898_900, 30, 4_087_631], [$pago['valor_salud_empleado'], $pago['valor_salud_empresa'], $pago['dias'], $pago['salario']]);
    }

    /** Antes quedaban juntos, con el presupuesto y la ARL del primero. */
    public function test_dos_contratos_en_el_mes_van_aparte(): void
    {
        $filas = Planilla::filas([$this->renglon(['dias' => 10]), $this->renglon(['dias' => 20, 'contrato_id' => 2])], static fn (array $renglon): array => ['salud' => $renglon['contrato_id'] * 1000.0, 'pension' => 0.0, 'fondo' => 0.0]);

        $this->assertEquals([[1, 1000, 510_000], [2, 2000, 509_000]], array_map(static fn (array $fila): array => [$fila['contrato_id'], $fila['valor_salud_empleado'], $fila['valor_salud_empresa']], $filas));
    }

    public function test_el_pago_de_las_vacaciones_no_va_y_sus_dias_llevan_el_fondo(): void
    {
        $filas = Planilla::filas([$this->renglon(['tipo_pago' => '40']), $this->renglon(['nombre' => 'VACACIONES - SUELDO PERSONAL DE NOMINA', 'fondo_vacaciones' => 40_900])], $this->pagado(0, 0, 0));

        $this->assertCount(1, $filas);
        $this->assertEquals([40_900, 511_000], [$filas[0]['valor_fondo'], $filas[0]['valor_salud_empresa']]);
    }

    public function test_lo_que_no_paga_la_entidad_queda_en_cero(): void
    {
        [$mesada] = Planilla::filas([$this->renglon(['valor_salud_empresa' => 0, 'valor_total_salud' => 70_100])], $this->pagado(70_000, 0, 0));

        $this->assertEquals([0, 70_000], [$mesada['valor_salud_empresa'], $mesada['valor_total_salud']]);
    }

    public function test_el_sueldo_y_su_novedad_no_pasan_de_treinta_dias(): void
    {
        $filas = Planilla::filas([$this->renglon(['nombre' => 'INCAPACIDADES', 'dias' => 21]), $this->renglon(['dias' => 10])], $this->pagado(0, 0, 0));

        $this->assertSame([21, 9], [$filas[0]['dias'], $filas[1]['dias']]);
    }

    private function pagado(float $salud, float $pension, float $fondo): callable
    {
        return static fn (array $renglon): array => ['salud' => $salud, 'pension' => $pension, 'fondo' => $fondo];
    }

    private function renglon(array $cambios): array
    {
        return [
            'type' => 'det', 'liquidacion_id' => 1, 'contrato_id' => 1, 'documento' => '10', 'tipo_pago' => '01', 'nombre' => 'SUELDO PERSONAL DE NOMINA', 'salario' => 4_087_631, 'dias' => 30, 'total' => 4_087_631,
            'valor_ibc' => 4_087_631, 'valor_ibc_para' => 4_087_631, 'valor_ibc_arl' => 4_087_631, 'valor_total_salud' => 511_000, 'valor_salud_empresa' => 347_400,
            'valor_total_pension' => 654_100, 'valor_pension_empresa' => 490_500, 'fondo_vacaciones' => 0, 'valor_arl' => 99_600, 'valor_aporte_ccf' => 163_600,
            'valor_aporte_sena' => 20_500, 'valor_aporte_icbf' => 122_700, 'valor_aporte_inst' => 40_900, 'valor_aporte_esap' => 20_500, ...$cambios,
        ];
    }
}
