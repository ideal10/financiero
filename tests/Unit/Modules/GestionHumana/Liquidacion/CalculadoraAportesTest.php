<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\AportesDelMes;
use Modules\GestionHumana\Liquidacion\CalculadoraAportes;
use Modules\GestionHumana\Liquidacion\FondoSolidaridad;
use Modules\GestionHumana\Liquidacion\RenglonNomina;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculadoraAportesTest extends TestCase
{
    private const float MINIMO = 1_750_905;

    /** Lo pagado en noviembre de 2026: antes la entidad salía con 100 de más, que se quitaban a mano. */
    public function test_se_redondea_el_aporte_completo_y_la_entidad_paga_el_resto(): void
    {
        [$sueldo] = $this->calcular([$this->pago(['salario' => 4_087_631])]);

        $this->assertEquals([163_600, 347_400, 511_000], [$sueldo['valor_salud_empleado'], $sueldo['valor_salud_empresa'], $sueldo['valor_total_salud']]);
        $this->assertEquals([163_600, 490_500, 654_100], [$sueldo['valor_pension_empleado'], $sueldo['valor_pension_empresa'], $sueldo['valor_total_pension']]);
        $this->assertEquals([99_600, 163_600, 20_500, 122_700, 40_900, 20_500], [$sueldo['valor_arl'], $sueldo['valor_aporte_ccf'], $sueldo['valor_aporte_sena'], $sueldo['valor_aporte_icbf'], $sueldo['valor_aporte_inst'], $sueldo['valor_aporte_esap']]);
        $this->assertEquals([4_087_631, 4_087_631, 4_087_631], [$sueldo['base_ibc'], $sueldo['base_para'], $sueldo['base_arl']]);
    }

    public function test_los_pagos_del_mes_se_redondean_juntos_y_el_mayor_lleva_la_diferencia(): void
    {
        $filas = $this->calcular([$this->pago(['tipo' => '07', 'total' => 1_000_001]), $this->pago(['salario' => 2_000_001])]);

        // 4 % de 3.000.002 son 120.000,08
        $this->assertEquals([40_000, 80_100], array_column($filas, 'valor_salud_empleado'));
    }

    /** En la planilla cada novedad es un registro, con su propio redondeo. */
    public function test_la_incapacidad_se_redondea_aparte_y_la_entidad_no_paga_lo_del_empleado(): void
    {
        [$incapacidad, $sueldo] = $this->calcular([
            $this->pago(['salario' => 2_248_136, 'dias' => 30, 'novedad' => 1]),
            $this->pago(['salario' => 2_248_136, 'dias' => 3]),
        ]);

        $this->assertEquals([90_000, 191_100, 0, 2_248_136], [$incapacidad['valor_salud_empleado'], $incapacidad['valor_salud_empresa'], $incapacidad['valor_arl'], $incapacidad['base_arl']]);
        $this->assertEquals([9_000, 19_200], [$sueldo['valor_salud_empleado'], $sueldo['valor_salud_empresa']]);
    }

    public function test_en_los_dias_de_vacaciones_el_empleado_ya_aporto_y_la_planilla_lleva_el_aporte_completo(): void
    {
        [$vacaciones] = $this->calcular([$this->pago(['salario' => 3_000_000, 'dias' => 10, 'novedad' => 2])]);

        $this->assertEquals([0, 125_000, 0, 160_000], [$vacaciones['valor_salud_empleado'], $vacaciones['valor_salud_empresa'], $vacaciones['valor_pension_empleado'], $vacaciones['valor_pension_empresa']]);
    }

    /** Antes cada renglón se comparaba solo con el tope, y no se cobraba. */
    public function test_el_fondo_sale_de_todo_lo_que_cotizo_en_el_mes(): void
    {
        $filas = $this->calcular([$this->pago(['salario' => 6_824_732]), $this->pago(['tipo' => '45', 'total' => 1_339_433])]);

        $this->assertEquals([81_700, 0], array_column($filas, 'valor_fondo'));
    }

    public function test_el_fondo_cuenta_las_otras_liquidaciones_del_mes_y_descuenta_lo_cobrado(): void
    {
        $sueldo = $this->pago(['salario' => 6_000_000]);

        $this->assertEquals(0, $this->calcular([$sueldo])[0]['valor_fondo']);
        $this->assertEquals(75_000, $this->calcular([$sueldo], new AportesDelMes(base: 1_500_000))[0]['valor_fondo']);
        $this->assertEquals(60_000, $this->calcular([$sueldo], new AportesDelMes(base: 1_500_000, fondo: 15_000))[0]['valor_fondo']);
        $this->assertEquals(0, $this->calcular([$sueldo], new AportesDelMes(base: 1_500_000, fondo: 80_000))[0]['valor_fondo']);
    }

    /** Los días de vacaciones suben la tarifa, pero no se descuentan otra vez. */
    public function test_el_fondo_de_las_vacaciones_se_descuenta_al_pagarlas(): void
    {
        $vacaciones = $this->pago(['salario' => 9_000_000, 'dias' => 20, 'novedad' => 2]);
        $sueldo = $this->pago(['salario' => 9_000_000, 'dias' => 10]);

        $filas = $this->calcular([$sueldo, $vacaciones]);
        $this->assertEquals([[30_000, 0], [0, 60_000]], [array_column($filas, 'valor_fondo'), array_column($filas, 'fondo_vacaciones')]);

        // El pago de 20 días es menor que el tope, pero el salario del mes no
        $pagadas = $this->calcular([$this->pago(['tipo' => '40', 'salario' => 9_000_000, 'dias' => 20])]);
        $this->assertEquals([60_000, 0], [$pagadas[0]['valor_fondo'], $pagadas[0]['fondo_vacaciones']]);

        $otras = new AportesDelMes(base: 6_000_000, baseVacaciones: 6_000_000);
        $this->assertEquals(30_000, $this->calcular([$sueldo], $otras)[0]['valor_fondo']);
    }

    public function test_quien_no_cotiza_a_pension_no_aporta_al_fondo(): void
    {
        $this->assertEquals(0, $this->calcular([$this->pago(['salario' => 9_000_000, 'pension' => 0])])[0]['valor_fondo']);
        $this->assertEquals(0, $this->calcular([$this->pago(['salario' => 9_000_000, 'ppe' => 'N'])])[0]['valor_fondo']);
    }

    public function test_se_cotiza_hasta_veinticinco_salarios_minimos_y_los_parafiscales_no_tienen_tope(): void
    {
        $filas = $this->calcular([$this->pago(['salario' => 40_000_000]), $this->pago(['tipo' => '07', 'total' => 10_000_000])], new AportesDelMes(base: 1_000_000));

        $this->assertEquals([40_000_000, 2_772_625], array_column($filas, 'base_ibc'));
        $this->assertEquals([40_000_000, 10_000_000], array_column($filas, 'base_para'));
    }

    /** Se guarda con su valor en `ibc` aunque no cotice; así estaba. */
    public function test_un_pago_que_no_cotiza_no_aporta_ni_gasta_el_tope(): void
    {
        $marcas = array_fill_keys(['pse', 'psr', 'ppe', 'ppr', 'parl', 'pccf', 'psena', 'picbf', 'pitec', 'pesap'], 'N');
        $filas = $this->calcular([$this->pago(['tipo' => '16', 'total' => 90_000_000, ...$marcas]), $this->pago(['salario' => 2_000_000])]);

        $this->assertEquals([90_000_000, 2_000_000], array_column($filas, 'base_ibc'));
        $this->assertEquals([0, 0], array_column($filas, 'valor_fondo'));
        $this->assertEquals([0, 80_000], array_column($filas, 'valor_salud_empleado'));
    }

    public function test_sin_renglones_no_hay_aportes(): void
    {
        $this->assertSame([], $this->calcular([]));
    }

    /** @return iterable<string, array{float, float}> */
    public static function rangos(): iterable
    {
        yield 'menos de cuatro' => [3.99, 0.0];
        yield 'cuatro' => [4, 0.01];
        yield 'dieciséis ya es el segundo rango' => [16, 0.012];
        yield 'más de veinte' => [24, 0.02];
    }

    #[DataProvider('rangos')]
    public function test_la_tarifa_del_fondo_por_salarios_minimos(float $salarios, float $tarifa): void
    {
        $this->assertSame($tarifa, $this->fondo()->tarifa($salarios * self::MINIMO));
    }

    /** @param  list<array<string, mixed>>  $filas */
    private function calcular(array $filas, AportesDelMes $otras = new AportesDelMes()): array
    {
        return (new CalculadoraAportes(self::MINIMO, $this->fondo()))->calcular(array_map(static fn (array $fila): RenglonNomina => RenglonNomina::fromRow($fila, self::MINIMO, false), $filas), $otras);
    }

    private function fondo(): FondoSolidaridad
    {
        return FondoSolidaridad::fromRows(array_map(
            static fn (array $rango): array => ['rangoinicial' => $rango[0] * self::MINIMO, 'porcentaje' => $rango[1]],
            [[20, 0.02], [4, 0.01], [16, 0.012], [17, 0.014]],
        ));
    }

    /** Un sueldo de treinta días que cotiza a todo, como lo entrega NovedadModel. */
    private function pago(array $cambios): array
    {
        return [
            'tipo' => '01', 'dias' => 30, 'periodo' => 30, 'total' => 0, 'salario' => 0, 'tipo_contrato' => 1,
            'pse' => 'S', 'psr' => 'S', 'ppe' => 'S', 'ppr' => 'S', 'parl' => 'S', 'pccf' => 'S', 'psena' => 'S', 'picbf' => 'S', 'pitec' => 'S', 'pesap' => 'S',
            'salud' => 0.04, 'salud_empresa' => 0.085, 'pension' => 0.04, 'pension_empresa' => 0.12, 'arl' => 0.02436,
            'aporte_ccf' => 0.04, 'aporte_sena' => 0.005, 'aporte_icbf' => 0.03, 'aporte_inst' => 0.01, 'aporte_esap' => 0.005,
            ...$cambios,
        ];
    }
}
