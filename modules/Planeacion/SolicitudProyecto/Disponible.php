<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

/**
 * Lo que se puede solicitar de un recurso: lo que hoy se puede certificar, que
 * sale de la ejecución presupuestal, y lo que Planeación ya modificó y
 * Presupuesto aún no tiene.
 */
final readonly class Disponible
{
    /**
     * @param  string  $rubro  Cupo::$rubro: los recursos con el mismo comparten el disponible
     */
    public function __construct(public float $porCertificar = 0.0, public float $porIncorporar = 0.0, public string $rubro = '')
    {
    }

    public function total(): float
    {
        return round($this->porCertificar + $this->porIncorporar, 2);
    }

    /**
     * Lo que suman varios recursos, sin contar dos veces el que comparten ni
     * restar los que ya se pasaron: es lo que se puede pedir.
     *
     * @param  iterable<self>  $disponibles
     */
    public static function sumar(iterable $disponibles): float
    {
        $rubros = [];
        foreach ($disponibles as $disponible) {
            $rubros[$disponible->rubro] = max(0.0, $disponible->total());
        }

        return round(array_sum($rubros), 2);
    }

    /**
     * @return array{disponible: float, por_certificar: float, por_incorporar: float, rubro: string}
     */
    public function toArray(): array
    {
        return ['disponible' => $this->total(), 'por_certificar' => $this->porCertificar, 'por_incorporar' => $this->porIncorporar, 'rubro' => $this->rubro];
    }
}
