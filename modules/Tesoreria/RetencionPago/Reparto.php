<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * Reparte el valor de una retención en partes proporcionales (los rubros de
 * una orden, los porcentajes de la parametrización) sin que se pierda ni
 * sobre un peso: cada parte va en pesos y la última recibe lo que falta,
 * incluidos los centavos.
 *
 * La obligación y el egreso reparten con esta clase y sobre los mismos rubros,
 * por eso lo que la obligación descuenta de cada cuenta por pagar es lo que el
 * egreso deja de pagar.
 */
final class Reparto
{
    /** Diferencia de porcentaje que se toma como redondeo de los decimales. */
    private const float TOLERANCE = 0.005;

    /**
     * @param  list<float>  $weights  un peso negativo cuenta como cero
     * @param  float|null  $total  la suma que equivale al valor completo (100 en porcentajes); null, la de los pesos
     * @return list<float> una parte por peso, en el mismo orden
     */
    public static function of(float $value, array $weights, ?float $total = null): array
    {
        $weights = array_map(static fn (float $weight): float => max(0.0, $weight), $weights);
        $sum = array_sum($weights);
        $total ??= $sum;
        if ($value <= 0 || $sum <= 0 || $total <= 0) {
            return array_map(static fn (): float => 0.0, $weights);
        }

        $isWhole = $sum >= $total - self::TOLERANCE;
        $last = max(array_keys(array_filter($weights, static fn (float $weight): bool => $weight > 0)));
        $parts = [];
        $accumulated = 0.0;
        $given = 0.0;
        foreach ($weights as $index => $weight) {
            $accumulated += $weight;
            $reached = $index >= $last && $isWhole ? $value : min($value, round($value * $accumulated / $total));
            $parts[] = round($reached - $given, 2);
            $given = $reached;
        }

        return $parts;
    }

    /**
     * Como of(), pero al centavo: para lo que debe cuadrar con lo que sale
     * del banco.
     *
     * @param  list<float>  $weights
     * @return list<float>
     */
    public static function inCents(float $value, array $weights, ?float $total = null): array
    {
        return array_map(static fn (float $cents): float => round($cents / 100, 2), self::of(round($value * 100), $weights, $total));
    }
}
