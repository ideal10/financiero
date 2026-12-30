<?php

declare(strict_types=1);

namespace Modules\GestionHumana\DiferenciasAportes;

/** Un aporte de un empleado en un mes: lo que se liquidó y lo que da el cálculo de hoy. */
final readonly class Diferencia
{
    /** Hasta aquí es la centena del redondeo, no otra base ni otra tarifa. */
    private const float REDONDEO = 100;

    public function __construct(
        public int $mes,
        public string $documento,
        public string $nombre,
        public Aporte $aporte,
        public float $liquidado,
        public float $recalculado,
    ) {
    }

    /** Positiva, faltó; negativa, se liquidó de más. */
    public function valor(): float
    {
        return round($this->recalculado - $this->liquidado, 2);
    }

    public function esDeRedondeo(): bool
    {
        return abs($this->valor()) <= self::REDONDEO;
    }
}
