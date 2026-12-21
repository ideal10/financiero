<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\DesequilibrioRecaudo;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class DesequilibrioRecaudoTest extends TestCase
{
    /**
     * @return list<array{mes: string, fuente: string, recaudo: float}>
     */
    private static function recaudos(string $fuente, float $valor): array
    {
        return array_map(fn (int $mes): array => ['mes' => sprintf('2026-%02d', $mes), 'fuente' => $fuente, 'recaudo' => $valor], [1, 2, 3, 4]);
    }

    public function test_proyecta_recaudo_y_compromisos_a_diciembre(): void
    {
        $compromisos = [
            '1.2.1' => ['2026-01' => 100.0, '2026-02' => 100.0, '2026-03' => 100.0, '2026-04' => 100.0, '2026-05' => 999.0],
            '1.3.2' => ['2026-01' => 100.0, '2026-02' => 100.0, '2026-03' => 100.0, '2026-04' => 100.0],
            '1.4.1' => ['2026-01' => 100.0, '2026-02' => 100.0, '2026-03' => 100.0, '2026-04' => 100.0],
        ];

        $filas = DesequilibrioRecaudo::calcular([...self::recaudos('1.2.1', 200), ...self::recaudos('1.3.2', 50)], $compromisos, new PeriodoPrediccion(2026, 4));

        $this->assertEqualsWithDelta([
            ['codigo' => '1.2.1', 'recaudo_historico' => 800.0, 'compromiso_historico' => 400.0, 'recaudo_proyectado' => 1600.0, 'compromiso_proyectado' => 800.0, 'recaudo_estimado' => 2400.0, 'compromiso_estimado' => 1200.0, 'brecha' => 1200.0, 'riesgo' => 'Sin alerta'],
            ['codigo' => '1.3.2', 'recaudo_historico' => 200.0, 'compromiso_historico' => 400.0, 'recaudo_proyectado' => 400.0, 'compromiso_proyectado' => 800.0, 'recaudo_estimado' => 600.0, 'compromiso_estimado' => 1200.0, 'brecha' => -600.0, 'riesgo' => 'Alto'],
        ], $filas, 0.01);
    }

    public function test_sin_cuatro_meses_de_cada_uno_no_sale(): void
    {
        $compromisos = ['1.2.1' => ['2026-01' => 100.0, '2026-02' => 100.0, '2026-03' => 100.0]];

        $this->assertSame([], DesequilibrioRecaudo::calcular(self::recaudos('1.2.1', 200), $compromisos, new PeriodoPrediccion(2026, 4)));
        $this->assertSame([], DesequilibrioRecaudo::calcular(self::recaudos('1.2.1', 200), ['1.2.1' => $compromisos['1.2.1'] + ['2026-04' => 1.0]], new PeriodoPrediccion(2026, 0)));
    }
}
