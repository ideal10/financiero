<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\DisponibilidadProyectada;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class DisponibilidadProyectadaTest extends TestCase
{
    use Registros;

    /**
     * Solo las dos fuentes de la legacy; el inicial de un año anterior del rango también suma.
     */
    public function test_el_saldo_por_apropiar_proyectado(): void
    {
        $registros = [
            self::registro('INICIAL', '2026-01-01', 1000, '1.2.1.0.00'),
            self::registro('INICIAL', '2025-01-01', 500, '1.2.4.3.03', vigencia: '2025'),
            ...self::mensuales('DISPONIBILIDAD', [1, 2, 3, 4], fn (): int => 100, '1.2.1.0.00'),
            self::registro('DISPONIBILIDAD_LIBERADA', '2026-02-20', 20, '1.2.1.0.00'),
            self::registro('DISPONIBILIDAD', '2026-05-01', 999, '1.2.1.0.00'),
            self::registro('DISPONIBILIDAD', '2026-03-01', 999, '1.2.1'),
        ];

        $this->assertEqualsWithDelta([
            'vigencia' => 2026, 'definitivo' => 1500.0, 'disponibilidad_actual' => 380.0, 'disponibilidad_proyectada' => 856.0, 'total_disponibilidad_proyectada' => 1236.0,
            'saldo_por_apropiar_actual' => 1120.0, 'saldo_por_apropiar_proyectado' => 264.0,
        ], DisponibilidadProyectada::calcular($registros, new PeriodoPrediccion(2026, 4)), 0.01);
    }

    public function test_con_menos_de_cuatro_meses_no_proyecta(): void
    {
        $registros = self::mensuales('DISPONIBILIDAD', [1, 2, 3], fn (): int => 100, '1.2.1.0.00');

        $this->assertSame(0.0, DisponibilidadProyectada::calcular($registros, new PeriodoPrediccion(2026, 3))['disponibilidad_proyectada']);
        $this->assertNull(DisponibilidadProyectada::calcular($registros, new PeriodoPrediccion(2026, 0)));
    }
}
