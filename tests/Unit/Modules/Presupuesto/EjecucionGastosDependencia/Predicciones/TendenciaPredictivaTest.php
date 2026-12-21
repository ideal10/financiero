<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\TendenciaPredictiva;
use PHPUnit\Framework\TestCase;

final class TendenciaPredictivaTest extends TestCase
{
    use Registros;

    /**
     * @return array<string, mixed>
     */
    private static function fuente(float $definitivo, float $comprometido, string $codigo = '1.2.1'): array
    {
        return ['codigo' => $codigo, 'nombre' => 'ICLD', 'definitivo' => $definitivo, 'compromisos_actual' => $comprometido];
    }

    public function test_proyecta_el_acumulado_a_diciembre_y_su_riesgo(): void
    {
        $registros = [...self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100), self::registro('COMPROMISO_LIBERADO', '2026-04-20', 0), self::registro('COMPROMISO', '2026-05-02', 999)];

        [$fila] = TendenciaPredictiva::calcular($registros, [self::fuente(1600, 400)], new PeriodoPrediccion(2026, 4));

        $this->assertSame(['codigo' => '1.2.1', 'nombre' => 'ICLD', 'definitivo' => 1600.0, 'compromisos_actuales' => 400.0, 'compromiso_proyectado' => 1200.0, 'saldo_proyectado' => 400.0, 'porcentaje_proyectado' => 75.0, 'disponible' => true, 'riesgo' => 'Alto'], $fila);
    }

    public function test_el_riesgo_por_el_saldo_proyectado(): void
    {
        $registros = self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100);
        $riesgo = fn (float $definitivo): string => TendenciaPredictiva::calcular($registros, [self::fuente($definitivo, 400)], new PeriodoPrediccion(2026, 4))[0]['riesgo'];

        $this->assertSame('Medio', $riesgo(1400));
        $this->assertSame('Bajo', $riesgo(1300));
    }

    public function test_no_baja_de_lo_comprometido(): void
    {
        $registros = self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100);

        $this->assertSame(5000.0, TendenciaPredictiva::calcular($registros, [self::fuente(6000, 5000)], new PeriodoPrediccion(2026, 4))[0]['compromiso_proyectado']);
    }

    public function test_sin_cuatro_meses_o_sin_definitivo_no_esta_disponible(): void
    {
        $tres = self::mensuales('COMPROMISO', [1, 2, 3], fn (): int => 100);
        $cuatro = self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100);

        $this->assertSame('No disponible', TendenciaPredictiva::calcular($tres, [self::fuente(1000, 300)], new PeriodoPrediccion(2026, 4))[0]['riesgo']);
        $this->assertFalse(TendenciaPredictiva::calcular($cuatro, [self::fuente(1000, 400)], new PeriodoPrediccion(2026, 3))[0]['disponible']);
        $this->assertFalse(TendenciaPredictiva::calcular($cuatro, [self::fuente(0, 400)], new PeriodoPrediccion(2026, 4))[0]['disponible']);
        $this->assertNull(TendenciaPredictiva::calcular($cuatro, [self::fuente(1000, 0, '1.3.2')], new PeriodoPrediccion(2026, 4))[0]['compromiso_proyectado']);
    }
}
