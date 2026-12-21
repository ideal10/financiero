<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PagosPendientes;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class PagosPendientesTest extends TestCase
{
    use Registros;

    public function test_lo_que_quedaria_sin_pagar(): void
    {
        $registros = [
            ...self::mensuales('OBLIGACION', [1, 2, 3, 4], fn (): int => 100, '1.3.2'),
            ...self::mensuales('EGRESO', [1, 2, 3, 4], fn (): int => 90),
            self::registro('OBLIGACION', '2025-03-01', 999, vigencia: '2025'),
        ];

        $this->assertEqualsWithDelta([
            'vigencia' => 2026, 'obligaciones_actuales' => 400.0, 'pagos_actuales' => 360.0, 'obligaciones_proyectadas' => 800.0, 'pagos_proyectados' => 720.0,
            'total_obligaciones_proyectadas' => 1200.0, 'total_pagos_proyectados' => 1080.0, 'pagos_pendientes' => 120.0,
        ], PagosPendientes::calcular($registros, new PeriodoPrediccion(2026, 4)), 0.01);
    }

    public function test_sin_cuatro_meses_de_cada_uno_no_hay_proyeccion(): void
    {
        $registros = [...self::mensuales('OBLIGACION', [1, 2, 3, 4], fn (): int => 100), ...self::mensuales('EGRESO', [1, 2, 3], fn (): int => 90)];

        $this->assertNull(PagosPendientes::calcular($registros, new PeriodoPrediccion(2026, 4)));
        $this->assertNull(PagosPendientes::calcular($registros, new PeriodoPrediccion(2026, 0)));
    }
}
