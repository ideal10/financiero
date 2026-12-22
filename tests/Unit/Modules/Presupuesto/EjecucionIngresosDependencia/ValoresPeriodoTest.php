<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresosDependencia;

use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;
use Modules\Presupuesto\EjecucionIngresosDependencia\ValoresPeriodo;
use PHPUnit\Framework\TestCase;

final class ValoresPeriodoTest extends TestCase
{
    public function test_la_pantalla_lleva_solo_lo_del_rango(): void
    {
        $valores = new ValoresPeriodo(new ValoresIngresos(1000, 200, 100, 550), new ValoresIngresos(0, 50, 0, 30));

        $this->assertEquals(['inicial' => 1000, 'adicion' => 200, 'reduccion' => 100, 'definitivo' => 1100, 'recaudo' => 550, 'saldo' => 550, 'porcentaje' => 50], $valores->pantalla());
        $this->assertSame(1150.0, $valores->acumulado()->definitivo());
        $this->assertSame(580.0, $valores->mas(new ValoresPeriodo())->acumulado()->recaudo);
    }

    public function test_el_porcentaje_va_en_puntos_enteros_y_es_cero_sin_definitivo(): void
    {
        $this->assertSame(67.0, ValoresPeriodo::porcentaje(new ValoresIngresos(3, 0, 0, 2)));
        $this->assertSame(0.0, ValoresPeriodo::porcentaje(new ValoresIngresos(0, 0, 0, 2)));
        $this->assertSame(0.0, ValoresPeriodo::porcentaje(new ValoresIngresos(0, 0, 5, 2)));
    }

    public function test_un_rubro_sale_con_solo_una_reduccion_o_con_movimientos_anteriores(): void
    {
        $this->assertTrue((new ValoresPeriodo(new ValoresIngresos(0, 0, 20)))->seMuestra());
        $this->assertTrue((new ValoresPeriodo(new ValoresIngresos(), new ValoresIngresos(recaudo: 5)))->seMuestra());
        $this->assertFalse((new ValoresPeriodo())->seMuestra());
        $this->assertFalse((new ValoresPeriodo(new ValoresIngresos(recaudo: -5)))->seMuestra());
    }

    public function test_la_alerta_es_el_definitivo_negativo_en_pesos_con_lo_anterior(): void
    {
        $this->assertTrue((new ValoresPeriodo(new ValoresIngresos(0, 0, 20)))->alerta());
        $this->assertFalse((new ValoresPeriodo(new ValoresIngresos(0, 0, 20), new ValoresIngresos(0, 20)))->alerta());
        $this->assertFalse((new ValoresPeriodo(new ValoresIngresos(0, 0, 0.4)))->alerta());
    }
}
