<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

/**
 * Cuánto más se le puede descontar a un empleado en un mes por libranza: debe
 * recibir al menos la mitad del neto de su salario, después de los descuentos de
 * ley (Ley 1527 de 2012, artículo 3, numeral 5).
 */
final readonly class CupoDescuento
{
    /**
     * @param  float  $deLey  salud, pensión, fondo de solidaridad y retención en la fuente
     * @param  float  $otros  los demás descuentos de ese mes a favor de terceros, embargos incluidos
     */
    public function __construct(public float $salario, public float $deLey, public float $otros, public float $salarioMinimo)
    {
    }

    public function neto(): float
    {
        return max(0.0, $this->salario - $this->deLey);
    }

    public function disponible(): float
    {
        return max(0.0, floor($this->neto() / 2) - $this->otros);
    }

    /**
     * Hasta dónde llega un embargo (Decreto 1848 de 1969, artículos 95 y 96). Es
     * solo una guía: el valor lo ordena el juez.
     *
     * @return array{alimentos: float, demas: float}
     */
    public function embargo(): array
    {
        return ['alimentos' => floor($this->salario / 2), 'demas' => floor(max(0.0, $this->salario - $this->salarioMinimo) / 5)];
    }

    /**
     * @return array{salario: float, de_ley: float, neto: float, otros: float, disponible: float, embargo: array{alimentos: float, demas: float}}
     */
    public function toArray(): array
    {
        return ['salario' => $this->salario, 'de_ley' => $this->deLey, 'neto' => $this->neto(), 'otros' => $this->otros, 'disponible' => $this->disponible(), 'embargo' => $this->embargo()];
    }
}
