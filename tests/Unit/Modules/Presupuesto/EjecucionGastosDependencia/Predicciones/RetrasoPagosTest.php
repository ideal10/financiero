<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\RetrasoPagos;
use PHPUnit\Framework\TestCase;

final class RetrasoPagosTest extends TestCase
{
    use Registros;

    public function test_la_brecha_de_obligaciones_sin_pagar_proyectada(): void
    {
        $registros = [
            ...self::mensuales('OBLIGACION', [1, 2, 3, 4], fn (): int => 100, '1.3.2'),
            ...self::mensuales('EGRESO', [1, 2, 3, 4], fn (): int => 50, '1.3.2'),
            ...self::mensuales('EGRESO_NOMINA', [1, 2, 3, 4], fn (): int => 30, '1.3.2'),
            ...self::mensuales('OBLIGACION', [1, 2, 3, 4], fn (): int => 100),
            ...self::mensuales('EGRESO', [1, 2, 3, 4], fn (): int => 100),
            ...self::mensuales('OBLIGACION', [1, 2, 3, 4], fn (): int => 100, '1.4.1'),
            ...self::mensuales('EGRESO', [1, 2, 3], fn (): int => 100, '1.4.1'),
        ];

        $filas = RetrasoPagos::calcular($registros, [['codigo' => '1.3.2', 'nombre' => 'SGP']], new PeriodoPrediccion(2026, 4));

        $this->assertEqualsWithDelta([
            ['codigo' => '1.2.1', 'nombre' => null, 'obligaciones_actuales' => 400.0, 'pagos_actuales' => 400.0, 'brecha_actual' => 0.0, 'obligaciones_proyectadas' => 800.0, 'pagos_proyectados' => 800.0, 'brecha_proyectada' => 0.0, 'necesidad' => 'Sin alerta'],
            ['codigo' => '1.3.2', 'nombre' => 'SGP', 'obligaciones_actuales' => 400.0, 'pagos_actuales' => 320.0, 'brecha_actual' => 80.0, 'obligaciones_proyectadas' => 800.0, 'pagos_proyectados' => 640.0, 'brecha_proyectada' => 240.0, 'necesidad' => 'Posible retraso'],
        ], $filas, 0.01);
    }
}
