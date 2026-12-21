<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\NecesidadTraslado;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class NecesidadTrasladoTest extends TestCase
{
    use Registros;

    public function test_las_cuentas_de_funcionamiento_que_no_alcanzan(): void
    {
        $registros = [
            self::registro('INICIAL', '2026-01-01', 1000, cuenta: '2.1.1.02'),
            self::registro('INICIAL', '2025-01-01', 9000, cuenta: '2.1.1.02', vigencia: '2025'),
            self::registro('ADICION', '2026-02-01', 100, cuenta: '2.1.1.02'),
            self::registro('REDUCCION', '2026-02-01', 100, cuenta: '2.1.1.02'),
            ...self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100, cuenta: '2.1.1.02'),
            self::registro('INICIAL', '2026-01-01', 5000, cuenta: '2.1.1.01'),
            ...self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100, cuenta: '2.1.1.01'),
            self::registro('INICIAL', '2026-01-01', 10, cuenta: '2.2.1.01'),
            ...self::mensuales('COMPROMISO', [1, 2, 3, 4], fn (): int => 100, cuenta: '2.2.1.01'),
        ];

        $this->assertEqualsWithDelta([[
            'codigo' => '2.1.1.02', 'nombre' => 'Cuenta 2.1.1.02', 'definitivo' => 1000.0, 'compromisos_actuales' => 400.0, 'compromisos_proyectados' => 800.0,
            'compromiso_proyectado' => 1200.0, 'saldo_proyectado' => -200.0, 'necesidad' => 'Necesita traslado',
        ]], NecesidadTraslado::calcular($registros, new PeriodoPrediccion(2026, 4)), 0.01);
    }

    public function test_con_el_anio_cerrado_no_proyecta_ni_pide_cuatro_meses(): void
    {
        $registros = [self::registro('INICIAL', '2026-01-01', 1000), self::registro('COMPROMISO', '2026-06-01', 1500)];

        $this->assertSame(-500.0, NecesidadTraslado::calcular($registros, new PeriodoPrediccion(2026, 12))[0]['saldo_proyectado']);
        $this->assertSame([], NecesidadTraslado::calcular($registros, new PeriodoPrediccion(2026, 11)));
        $this->assertSame([], NecesidadTraslado::calcular($registros, new PeriodoPrediccion(2026, 0)));
    }
}
