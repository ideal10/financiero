<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\MesesCriticos;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class MesesCriticosTest extends TestCase
{
    use Registros;

    public function test_los_meses_historicos_y_los_proyectados(): void
    {
        $registros = [
            ...self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (int $mes): int => 100 * $mes),
            self::registro('COMPROMISO_LIBERADO', '2026-02-01', 50),
            ...self::mensuales('OBLIGACION', [1, 2, 3, 4], fn (): int => 50),
            ...self::mensuales('EGRESO', [1, 2, 3, 4], fn (): int => 30),
            ...self::mensuales('EGRESO_NOMINA', [1, 2, 3, 4], fn (): int => 10),
        ];

        $meses = MesesCriticos::calcular($registros, new PeriodoPrediccion(2026, 4));

        $this->assertCount(12, $meses);
        $this->assertSame(['mes' => '2026-02', 'nombre_mes' => 'Febrero 2026', 'tipo' => 'Historico', 'compromisos' => 200.0, 'obligaciones' => 50.0, 'pagos' => 40.0], $meses[1]);
        $this->assertSame('Proyectado', $meses[11]['tipo']);
        $this->assertEqualsWithDelta([1200.0, 50.0, 40.0], [$meses[11]['compromisos'], $meses[11]['obligaciones'], $meses[11]['pagos']], 0.01);
    }

    public function test_sin_cuatro_meses_lo_proyectado_es_cero(): void
    {
        $meses = MesesCriticos::calcular(self::mensuales('COMPROMISO', [1, 2], fn (): int => 100), new PeriodoPrediccion(2026, 2));

        $this->assertSame([100.0, 0.0], [$meses[1]['compromisos'], $meses[2]['compromisos']]);
        $this->assertSame([], MesesCriticos::calcular([], new PeriodoPrediccion(2026, 0)));
        $this->assertSame('Historico', MesesCriticos::calcular([], new PeriodoPrediccion(2025, 12))[11]['tipo']);
    }
}
