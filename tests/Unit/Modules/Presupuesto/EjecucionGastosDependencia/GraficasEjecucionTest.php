<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastosDependencia\GraficasEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;
use PHPUnit\Framework\TestCase;

final class GraficasEjecucionTest extends TestCase
{
    /**
     * @return list<RegistroEjecucion>
     */
    private static function registros(): array
    {
        $r = fn (string $movimiento, string $fecha, float $valor, string $fuente = '1.2.1'): RegistroEjecucion => new RegistroEjecucion($movimiento, $fecha, '2025', '2.1.1.01', '', $fuente, $valor, $fuente === '1.2.1' ? 'ICLD' : 'SGP');

        return [
            $r('INICIAL', '2025-01-01', 1000),
            $r('INICIAL', '2025-01-01', 500, '1.3.2'),
            $r('ADICION', '2025-02-10', 200),
            $r('REDUCCION', '2025-03-05', 100, '1.3.2'),
            $r('DISPONIBILIDAD', '2025-02-01', 800),
            $r('DISPONIBILIDAD_LIBERADA', '2025-03-01', 50),
            $r('COMPROMISO', '2025-02-15', 600),
            $r('COMPROMISO', '2025-03-15', 300, '1.3.2'),
            $r('COMPROMISO_LIBERADO', '2025-03-20', 100),
            $r('OBLIGACION', '2025-03-01', 400),
            $r('EGRESO', '2025-03-10', 250),
            $r('EGRESO_NOMINA', '2025-03-11', 50.004),
            $r('COMPROMISO', '2025-02-01', 7, ''),
        ];
    }

    public function test_el_resumen_del_rango(): void
    {
        $gastos = GraficasEjecucion::construir(self::registros(), '2025-01-01', '2025-03-31')['gastos'];

        $this->assertSame(1600.0, $gastos['definitivo']);
        $this->assertSame(750.0, $gastos['disponibilidad_actual']);
        $this->assertSame(807.0, $gastos['compromisos_actual']);
        $this->assertSame(300.0, $gastos['pagos']);
        $this->assertSame(793.0, $gastos['saldo_por_comprometer']);
        $this->assertSame(407.0, $gastos['saldo_por_obligar']);
        $this->assertSame(100.0, $gastos['saldo_por_pagar']);
        $this->assertSame(50.0, $gastos['porcentaje_ejecucion']);
        $this->assertSame(19.0, $gastos['porcentaje_pagos']);
    }

    public function test_por_fuente_sin_los_movimientos_sin_fuente(): void
    {
        $fuentes = GraficasEjecucion::construir(self::registros(), '2025-01-01', '2025-03-31')['fuentes'];

        $this->assertSame(['1.2.1', '1.3.2'], array_column($fuentes, 'codigo'));
        $this->assertSame(['ICLD', 'SGP'], array_column($fuentes, 'nombre'));
        $this->assertSame([1200.0, 400.0], array_column($fuentes, 'definitivo'));
        $this->assertSame([500.0, 300.0], array_column($fuentes, 'compromisos_actual'));
        $this->assertSame([41.67, 75.0], array_column($fuentes, 'porcentaje_ejecucion'));
    }

    public function test_las_fuentes_van_por_codigo(): void
    {
        $registros = [...self::registros(), new RegistroEjecucion('INICIAL', '2025-01-01', '2025', '2.1', '', '1.0.9', 5)];

        $this->assertSame(['1.0.9', '1.2.1', '1.3.2'], array_column(GraficasEjecucion::fuentes($registros), 'codigo'));
    }

    /**
     * Cada mes lleva todo el inicial y el definitivo va acumulando las modificaciones.
     */
    public function test_cada_mes_lleva_el_inicial_y_el_definitivo_acumulado(): void
    {
        $mensual = GraficasEjecucion::construir(self::registros(), '2025-01-01', '2025-03-31')['mensual'];

        $this->assertSame(['Enero', 'Febrero', 'Marzo'], array_column($mensual, 'nombre'));
        $this->assertSame([1500.0, 1500.0, 1500.0], array_map(fn (array $mes): float => $mes['gastos']['inicial'], $mensual));
        $this->assertSame([1500.0, 1700.0, 1600.0], array_map(fn (array $mes): float => $mes['gastos']['definitivo'], $mensual));
        $this->assertSame([0.0, 607.0, 200.0], array_map(fn (array $mes): float => $mes['gastos']['compromisos_actual'], $mensual));
    }

    /**
     * La legacy calculaba los saldos del mes antes de cambiar su definitivo por el acumulado.
     */
    public function test_los_saldos_del_mes_usan_el_definitivo_del_mes(): void
    {
        $marzo = GraficasEjecucion::construir(self::registros(), '2025-01-01', '2025-03-31')['mensual'][2]['gastos'];

        $this->assertSame(1600.0, $marzo['definitivo']);
        $this->assertSame(1200.0, $marzo['saldo_por_comprometer']);
        $this->assertSame(1450.0, $marzo['saldo_por_apropiar']);
        $this->assertSame(14.0, $marzo['porcentaje_ejecucion']);
    }

    public function test_los_compromisos_netos_por_fuente_y_mes(): void
    {
        $this->assertSame(
            ['1.2.1' => ['2025-02' => 600.0, '2025-03' => -100.0], '1.3.2' => ['2025-03' => 300.0]],
            GraficasEjecucion::construir(self::registros(), '2025-01-01', '2025-03-31')['compromisos_fuentes'],
        );
    }

    public function test_sin_definitivo_los_porcentajes_son_cero(): void
    {
        $gastos = GraficasEjecucion::resumen([new RegistroEjecucion('COMPROMISO', '2025-02-01', '2025', '2.1', '', '1.2.1', 10)]);

        $this->assertSame([0.0, 0.0], [$gastos['porcentaje_ejecucion'], $gastos['porcentaje_pagos']]);
    }
}
