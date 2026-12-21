<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;

/**
 * Registros de 2026 armados a mano para las predicciones.
 */
trait Registros
{
    private static function registro(string $movimiento, string $fecha, float $valor, string $fuente = '1.2.1', string $cuenta = '2.1.1.01', string $vigencia = '2026'): RegistroEjecucion
    {
        return new RegistroEjecucion($movimiento, $fecha, $vigencia, $cuenta, '', $fuente, $valor, 'Fuente '.$fuente, 'Cuenta '.$cuenta);
    }

    /**
     * Un movimiento el día 15 de cada mes, con el valor que da la función del mes.
     *
     * @param  list<int>  $meses
     * @return list<RegistroEjecucion>
     */
    private static function mensuales(string $movimiento, array $meses, callable $valor, string $fuente = '1.2.1', string $cuenta = '2.1.1.01'): array
    {
        return array_map(fn (int $mes): RegistroEjecucion => self::registro($movimiento, sprintf('2026-%02d-15', $mes), (float) $valor($mes), $fuente, $cuenta), $meses);
    }
}
