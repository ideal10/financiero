<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use Modules\GestionHumana\Retencion\CalculadoraRetencion;
use Modules\GestionHumana\Retencion\ClasePago;
use Modules\GestionHumana\Retencion\Deducciones;
use Modules\GestionHumana\Retencion\PagosMes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Con una UVT de 1.000 pesos: las cifras en miles son las UVT. */
final class CalculadoraRetencionTest extends TestCase
{
    private CalculadoraRetencion $calculadora;

    protected function setUp(): void
    {
        $this->calculadora = new CalculadoraRetencion(1000);
    }

    #[DataProvider('tramos')]
    public function test_la_tabla_del_articulo_383(float $uvt, float $impuesto): void
    {
        $this->assertEqualsWithDelta($impuesto * 1000, $this->calculadora->tabla($uvt * 1000), 0.01);
    }

    /** @return list<array{float, float}> */
    public static function tramos(): array
    {
        return [[0, 0], [95, 0], [100, 0.95], [150, 10.45], [200, 24], [360, 68.8], [400, 82.2], [700, 183], [1000, 288.35], [2400, 809]];
    }

    public function test_resta_los_aportes_y_la_parte_exenta(): void
    {
        $mes = $this->calculadora->procedimiento1(new PagosMes(laboral: 200_000, aportes: 16_000), new Deducciones())['mes'];

        $this->assertSame(46_000.0, $mes->exenta);
        $this->assertSame(138_000.0, $mes->base());
    }

    public function test_cada_deduccion_tiene_su_tope_mensual(): void
    {
        $mes = $this->calculadora->procedimiento1(new PagosMes(laboral: 1_000_000), new Deducciones(true, 150_000, 20_000))['mes'];
        $this->assertSame([32_000.0, 100_000.0, 16_000.0], [$mes->dependientes, $mes->vivienda, $mes->medicina]);

        $this->assertSame(20_000.0, $this->calculadora->procedimiento1(new PagosMes(laboral: 200_000), new Deducciones(true))['mes']->dependientes);
    }

    public function test_deducciones_y_parte_exenta_no_pasan_del_40_por_ciento(): void
    {
        $mes = $this->calculadora->procedimiento1(new PagosMes(laboral: 210_000, aportes: 10_000), new Deducciones(false, 100_000))['mes'];

        $this->assertSame(125_000.0, $mes->pedido());
        $this->assertSame(80_000.0, $mes->aceptado);
        $this->assertSame(120_000.0, $mes->base());
    }

    public function test_los_topes_en_uvt_son_del_anio_y_no_de_cada_mes(): void
    {
        $pago = new PagosMes(laboral: 1_000_000);

        $this->assertSame(250_000.0, $this->calculadora->procedimiento1($pago, new Deducciones())['mes']->exenta);
        $usada = $this->calculadora->exentaUsada([$pago, $pago, $pago]);
        $this->assertSame(750_000.0, $usada);
        $this->assertSame(40_000.0, $this->calculadora->procedimiento1($pago, new Deducciones(), $usada)['mes']->exenta);
        $this->assertSame(790_000.0, $this->calculadora->exentaUsada(array_fill(0, 6, $pago)));
    }

    public function test_en_el_procedimiento_1_la_prima_de_navidad_va_aparte(): void
    {
        $calculo = $this->calculadora->procedimiento1(new PagosMes(laboral: 120_000, navidad: 200_000), new Deducciones());

        $this->assertSame(0.0, $calculo['retencion']);
        $this->assertSame(150_000.0, $calculo['navidad']->base());
        $this->assertEqualsWithDelta(10_450, $calculo['retencionNavidad'], 0.01);
    }

    public function test_la_mesada_paga_solo_sobre_lo_que_pasa_de_mil_uvt(): void
    {
        $this->assertSame(0.0, $this->calculadora->procedimiento1(new PagosMes(mesada: 1_000_000), new Deducciones())['retencion']);
        $this->assertEqualsWithDelta(950, $this->calculadora->procedimiento1(new PagosMes(mesada: 1_100_000), new Deducciones())['retencion'], 0.01);
    }

    public function test_el_porcentaje_fijo_divide_por_13_y_con_menos_de_un_anio_por_los_meses(): void
    {
        // 12 meses de 260 = 3.120; menos 25 %, 2.340; entre 13, 180: (180-150)*28 % + 10 = 18,4.
        $this->assertEqualsWithDelta(18.4 / 180, $this->calculadora->porcentajeFijo(array_fill(0, 12, new PagosMes(laboral: 260_000)), 12, new Deducciones()), 1e-9);
        // 6 meses de 240 = 1.440; menos 25 %, 1.080; entre 6, 180.
        $this->assertEqualsWithDelta(18.4 / 180, $this->calculadora->porcentajeFijo(array_fill(0, 6, new PagosMes(laboral: 240_000)), 6, new Deducciones()), 1e-9);
        $this->assertSame(0.0, $this->calculadora->porcentajeFijo([], 12, new Deducciones()));
    }

    public function test_el_procedimiento_2_aplica_el_porcentaje_a_todo_el_mes_con_la_prima(): void
    {
        $this->assertEqualsWithDelta(30_000, $this->calculadora->procedimiento2(new PagosMes(laboral: 200_000, navidad: 200_000), new Deducciones(), 0.10)['retencion'], 0.01);
    }

    public function test_que_pagos_entran(): void
    {
        $this->assertSame(ClasePago::SinRetencion, ClasePago::de('27'));
        $this->assertSame(ClasePago::SinRetencion, ClasePago::de('52'));
        $this->assertSame(ClasePago::PrimaNavidad, ClasePago::de('15'));
        $this->assertSame(ClasePago::Laboral, ClasePago::de('48'));
        $this->assertSame(0.0, PagosMes::pago('49', 100, 4)->aportes);
    }
}
