<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastosDependencia\ValoresDependencia;
use PHPUnit\Framework\TestCase;

final class ValoresDependenciaTest extends TestCase
{
    private static function valores(): ValoresDependencia
    {
        return ValoresDependencia::vacios()
            ->con('inicial', 1000)
            ->con('adicion', 200)
            ->con('adicion', 50, ValoresDependencia::ANTERIOR)
            ->con('contracredito', 100)
            ->con('disponibilidad', 700)
            ->con('disponibilidad_liberados', 50)
            ->con('disponibilidad', 100, ValoresDependencia::ANTERIOR)
            ->con('compromisos', 600)
            ->con('compromisos_liberados', 30)
            ->con('obligacion', 400)
            ->con('pagos', 300);
    }

    public function test_el_resumen_lleva_las_columnas_de_la_legacy(): void
    {
        $resumen = self::valores()->resumen();

        $this->assertSame(1100.0, $resumen['definitivo']);
        $this->assertSame(1150.0, $resumen['definitivo_total']);
        $this->assertSame(650.0, $resumen['disponibilidad_definitivo']);
        $this->assertSame(750.0, $resumen['disponibilidad_definitivo_total']);
        $this->assertSame(800.0, $resumen['disponibilidad_total']);
        $this->assertSame(570.0, $resumen['compromisos_definitivo']);
        $this->assertSame(450.0, $resumen['saldo_por_apropiar']);
        $this->assertSame(530.0, $resumen['saldo_por_comprometer']);
        $this->assertSame(170.0, $resumen['saldo_por_obligar']);
        $this->assertSame(100.0, $resumen['saldo_por_pagar']);
        $this->assertSame(50.0, $resumen['adicion_anterior']);
        $this->assertSame(250.0, $resumen['adicion_total']);
    }

    /**
     * `round(x, 2) * 100`, sin el ruido de coma flotante que la legacy mostraba (`28.999999999999996%`).
     */
    public function test_los_porcentajes_son_enteros_sobre_el_definitivo(): void
    {
        $resumen = self::valores()->resumen();

        $this->assertSame(52.0, $resumen['porcentaje_ejecucion']);
        $this->assertSame(27.0, $resumen['porcentaje_pagos']);
        $this->assertSame(29.0, ValoresDependencia::vacios()->con('inicial', 100)->con('compromisos', 29)->resumen()['porcentaje_ejecucion']);
        $this->assertSame(0.0, ValoresDependencia::vacios()->con('compromisos', 29)->resumen()['porcentaje_ejecucion']);
    }

    public function test_el_total_con_que_la_legacy_descartaba_rubros(): void
    {
        $this->assertSame(1000.0 + 250 + 100 + 750 + 570 + 400 + 300, self::valores()->total());
        $this->assertSame(-50.0, ValoresDependencia::vacios()->con('disponibilidad_liberados', 50)->total());
    }

    public function test_la_alerta_de_la_legacy(): void
    {
        $this->assertFalse(self::valores()->alerta());
        $this->assertTrue(self::valores()->con('pagos', 200)->alerta());
        $this->assertTrue(ValoresDependencia::vacios()->con('inicial', 100)->con('disponibilidad', 150)->alerta());
        $this->assertTrue(ValoresDependencia::vacios()->con('inicial', 100)->con('compromisos', 10)->alerta());
        $this->assertFalse(ValoresDependencia::vacios()->con('inicial', 100)->con('disponibilidad', 100.4)->alerta());
    }

    public function test_sumar_junta_el_periodo_y_el_anterior(): void
    {
        $suma = self::valores()->mas(self::valores());

        $this->assertSame(2000.0, $suma->inicial);
        $this->assertSame(100.0, $suma->anterior['adicion']);
        $this->assertSame(1200.0, $suma->periodo['compromisos']);
    }
}
