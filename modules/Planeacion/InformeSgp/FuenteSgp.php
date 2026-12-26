<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

/** Una fuente del SGP en la vigencia: lo que entró y lo que se gastó de ella. */
final readonly class FuenteSgp
{
    /** Los valores que se suman, en su orden. `gastos` es inversión más funcionamiento. */
    public const array VALORES = ['ingresos', 'recaudo', 'inversion', 'funcionamiento', 'rp', 'cxp', 'egreso', 'disponible'];

    public function __construct(
        public string $codigo,
        public string $nombre,
        public ParticipacionSgp $participacion,
        public float $ingresos,
        public float $recaudo,
        public float $inversion,
        public float $funcionamiento,
        public float $rp,
        public float $cxp,
        public float $egreso,
    ) {
    }

    /** Lo presupuestado para gastar. */
    public function gastos(): float
    {
        return round($this->inversion + $this->funcionamiento, 2);
    }

    /** Lo recaudado que falta por comprometer; negativo si se comprometió más de lo que ha entrado. */
    public function disponible(): float
    {
        return round($this->recaudo - $this->rp, 2);
    }

    /**
     * @return array{ingresos: float, recaudo: float, inversion: float, funcionamiento: float, rp: float, cxp: float, egreso: float, disponible: float}
     */
    public function valores(): array
    {
        return [
            'ingresos' => $this->ingresos,
            'recaudo' => $this->recaudo,
            'inversion' => $this->inversion,
            'funcionamiento' => $this->funcionamiento,
            'rp' => $this->rp,
            'cxp' => $this->cxp,
            'egreso' => $this->egreso,
            'disponible' => $this->disponible(),
        ];
    }

    /**
     * @param  list<self>  $fuentes
     * @return array{ingresos: float, recaudo: float, inversion: float, funcionamiento: float, rp: float, cxp: float, egreso: float, disponible: float}
     */
    public static function sumar(array $fuentes): array
    {
        $filas = array_map(static fn (self $fuente): array => $fuente->valores(), $fuentes);
        $sumas = [];
        foreach (self::VALORES as $campo) {
            $sumas[$campo] = round(array_sum(array_column($filas, $campo)), 2);
        }

        return $sumas;
    }
}
