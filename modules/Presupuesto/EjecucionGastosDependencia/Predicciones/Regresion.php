<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use Phpml\Regression\LeastSquares;
use Throwable;

/**
 * La regresión lineal por mínimos cuadrados de php-ml que usaba la legacy.
 */
final class Regresion
{
    /**
     * Entrena con las muestras y predice cada una de las `futuras`; null si
     * no se puede entrenar (la legacy fallaba entera, salvo en la tendencia).
     *
     * @param  list<list<int|float>>  $muestras
     * @param  list<int|float>  $objetivos
     * @param  list<list<int|float>>  $futuras
     * @return list<float>|null
     */
    public static function predecir(array $muestras, array $objetivos, array $futuras): ?array
    {
        try {
            $modelo = new LeastSquares();
            $modelo->train($muestras, $objetivos);

            return array_map(fn (array $muestra): float => (float) $modelo->predict($muestra), $futuras);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * La suma de lo proyectado para los meses, sin valores negativos (`max(0, …)` de la legacy).
     *
     * @param  list<float>  $proyecciones
     */
    public static function sumaPositiva(array $proyecciones): float
    {
        return array_sum(array_map(fn (float $valor): float => max(0.0, $valor), $proyecciones));
    }

    /**
     * Muestras `[mes]` del 1 al último mes.
     *
     * @return list<list<int>>
     */
    public static function meses(int $hasta): array
    {
        return $hasta < 1 ? [] : array_map(fn (int $mes): array => [$mes], range(1, $hasta));
    }
}
