<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\AgotamientoFuentes;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class AgotamientoFuentesTest extends TestCase
{
    use Registros;

    public function test_la_fecha_en_que_se_agota_el_saldo(): void
    {
        $registros = self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100);
        $fuente = ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'definitivo' => 650.0, 'compromisos_actual' => 400.0];

        [$fila] = AgotamientoFuentes::calcular($registros, [$fuente], new PeriodoPrediccion(2026, 4));

        $this->assertSame(['codigo' => '1.2.1', 'nombre' => 'ICLD', 'definitivo' => 650.0, 'compromisos_actuales' => 400.0, 'saldo_disponible' => 250.0, 'promedio_mensual' => 100.0, 'meses_estimados' => 3, 'fecha_agotamiento' => '2026-07-30', 'disponible' => true], $fila);
    }

    /**
     * Cuenta el mes con un compromiso y su liberación aunque se anulen, y divide entre todos los meses completos.
     */
    public function test_los_meses_con_movimiento_y_el_promedio_como_la_legacy(): void
    {
        $registros = [...self::mensuales('COMPROMISO', [1, 2, 3], fn (): int => 120), self::registro('COMPROMISO', '2026-04-01', 50), self::registro('COMPROMISO_LIBERADO', '2026-04-02', 50)];
        $fuente = ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'definitivo' => 1000.0, 'compromisos_actual' => 360.0];

        [$fila] = AgotamientoFuentes::calcular($registros, [$fuente], new PeriodoPrediccion(2026, 6));

        $this->assertSame(60.0, $fila['promedio_mensual']);
        $this->assertSame(11, $fila['meses_estimados']);
        $this->assertSame('2027-05-30', $fila['fecha_agotamiento']);
    }

    public function test_sin_saldo_o_sin_ritmo_no_esta_disponible(): void
    {
        $registros = self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (int $mes): int => $mes === 1 ? 100 : -50);
        $fuente = fn (float $definitivo, float $comprometido): array => ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'definitivo' => $definitivo, 'compromisos_actual' => $comprometido];

        $this->assertFalse(AgotamientoFuentes::calcular($registros, [$fuente(100, 100)], new PeriodoPrediccion(2026, 4))[0]['disponible']);
        $this->assertFalse(AgotamientoFuentes::calcular($registros, [$fuente(500, 100)], new PeriodoPrediccion(2026, 4))[0]['disponible']);
        $this->assertFalse(AgotamientoFuentes::calcular([], [$fuente(500, 100)], new PeriodoPrediccion(2026, 4))[0]['disponible']);
    }
}
