<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresosDependencia;

use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\EjecucionIngresosDependencia\GraficasIngresos;
use PHPUnit\Framework\TestCase;

final class GraficasIngresosTest extends TestCase
{
    private static function movimiento(string $columna, float $valor, string $fuente = '1.2.1.0.00', string $origen = ''): MovimientoIngreso
    {
        return new MovimientoIngreso(columna: $columna, cuenta: '1.1', fuente: $fuente, seccion: '16', medioPago: 'CSF', vigenciaGasto: '1', valor: $valor, origen: $origen);
    }

    public function test_el_definitivo_se_acumula_y_el_sgp_va_aparte_sin_reservas(): void
    {
        $inicial = self::movimiento('inicial', 1000);
        $enero = [$inicial, self::movimiento('adicion', 200), self::movimiento('recaudo', 50, '1.2.4.1.01')];
        $febrero = [$inicial, self::movimiento('reduccion', 100), self::movimiento('recaudo', 30), self::movimiento('recaudo', 15, '1.2.4.2.02'), self::movimiento('recaudo', 5, '1.2.4.2.02', 'reservas')];
        $graficas = GraficasIngresos::construir([
            'total' => [$inicial, ...array_slice($enero, 1), ...array_slice($febrero, 1)],
            'meses' => [['mes' => '2025-01', 'nombre' => 'Enero', 'movimientos' => $enero], ['mes' => '2025-02', 'nombre' => 'Febrero', 'movimientos' => $febrero]],
        ]);

        $this->assertSame([1200.0, 1100.0], array_column($graficas['mensual'], 'definitivo'));
        $this->assertSame([50.0, 50.0], array_column($graficas['mensual'], 'recaudo'));
        $this->assertSame([50.0, 15.0], array_column($graficas['mensual'], 'recaudo_sgp'));
        $this->assertSame([1100.0, 100.0, 1000.0], [$graficas['resumen']['definitivo'], $graficas['resumen']['recaudo'], $graficas['resumen']['saldo']]);
    }
}
