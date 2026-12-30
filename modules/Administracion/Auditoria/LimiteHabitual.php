<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Lo usual en una serie de cantidades (operaciones por día, ediciones de un
 * registro) y hasta dónde llega lo normal en ella. Usa cuartiles y no el
 * promedio, para que unos pocos días muy altos no suban el límite: es el
 * "valor extremo" de Tukey, el tercer cuartil más tres veces la distancia entre
 * el primero y el tercero.
 */
final readonly class LimiteHabitual
{
    private const int DISTANCIAS = 3;

    private function __construct(
        public float $usual,
        public float $limit,
    ) {
    }

    /**
     * @param  non-empty-list<int>  $values
     */
    public static function of(array $values): self
    {
        sort($values);
        $third = self::quantile($values, 0.75);

        // Cuando casi todos los valores son iguales la distancia es cero: se toma uno, para no señalar la diferencia más pequeña.
        return new self(
            self::quantile($values, 0.5),
            $third + self::DISTANCIAS * max(1, $third - self::quantile($values, 0.25)),
        );
    }

    /**
     * @param  non-empty-list<int>  $sorted
     */
    private static function quantile(array $sorted, float $part): float
    {
        $position = (count($sorted) - 1) * $part;
        $below = $sorted[(int) floor($position)];

        return $below + ($sorted[(int) ceil($position)] - $below) * ($position - floor($position));
    }
}
