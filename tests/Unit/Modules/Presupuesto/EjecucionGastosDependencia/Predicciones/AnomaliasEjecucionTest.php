<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\AnomaliasEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class AnomaliasEjecucionTest extends TestCase
{
    use Registros;

    /**
     * Los pagos de cinco meses iguales no tienen desviación y no se evalúan.
     */
    public function test_el_mes_que_se_sale_de_los_demas(): void
    {
        $valores = [1 => 10, 12, 8, 10, 10, 100];
        $registros = [
            ...self::mensuales('OBLIGACION', [1, 2, 3, 4, 5, 6], fn (int $mes): int => $valores[$mes]),
            ...self::mensuales('EGRESO', [1, 2, 3, 4, 5], fn (): int => 10),
            self::registro('EGRESO_NOMINA', '2026-06-01', 2000),
            self::registro('OBLIGACION', '2026-07-01', 9999),
        ];

        $anomalias = AnomaliasEjecucion::calcular($registros, new PeriodoPrediccion(2026, 6));

        $this->assertSame([['Obligaciones', '2026-06', 'Anomalía alta']], array_map(fn (array $a): array => [$a['tipo'], $a['mes'], $a['clasificacion']], $anomalias));
        $this->assertSame('Junio 2026', $anomalias[0]['nombre_mes']);
        $this->assertSame('Fuente 1.2.1', $anomalias[0]['nombre']);
        $this->assertSame(10.0, $anomalias[0]['promedio_historico']);
        $this->assertEqualsWithDelta(sqrt(1.6), $anomalias[0]['desviacion'], 1e-9);
        $this->assertSame(71.15, $anomalias[0]['z_score']);
    }

    public function test_la_clasificacion_por_el_puntaje(): void
    {
        $clasificacion = function (float $ultimo): string {
            $valores = [1 => 10, 12, 8, 10, 10, 10, 12, 8, 10, 10, $ultimo];
            $anomalias = AnomaliasEjecucion::calcular(self::mensuales('COMPROMISO', range(1, 11), fn (int $mes): float => $valores[$mes]), new PeriodoPrediccion(2026, 11));

            return $anomalias[0]['clasificacion'] ?? 'Ninguna';
        };

        $this->assertSame('Ninguna', $clasificacion(13));
        $this->assertSame('Anomalía baja', $clasificacion(13.3));
        $this->assertSame('Anomalía media', $clasificacion(13.9));
        $this->assertSame('Anomalía alta', $clasificacion(15.2));
    }

    public function test_hacen_falta_cinco_meses_con_movimiento(): void
    {
        $registros = self::mensuales('OBLIGACION', [1, 2, 3, 6], fn (int $mes): int => $mes === 6 ? 1000 : 10);

        $this->assertSame([], AnomaliasEjecucion::calcular($registros, new PeriodoPrediccion(2026, 6)));
        $this->assertSame([], AnomaliasEjecucion::calcular($registros, new PeriodoPrediccion(2026, 0)));
    }
}
