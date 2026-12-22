<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ValorRpRubros;

/**
 * Un rubro de un RP con su valor, ya sin lo reversado.
 */
final readonly class FilaValorRp
{
    public function __construct(
        public string $rubro,
        public string $nombreRubro,
        public string $fuente,
        public string $nombreFuente,
        public string $rp,
        public string $vigencia,
        public string $cdp,
        public string $fecha,
        public string $tercero,
        public string $contrato,
        public string $objeto,
        public float $valor,
    ) {
    }

    public function fechaMostrada(): string
    {
        return implode('/', array_reverse(explode('-', $this->fecha)));
    }

    /**
     * La fila como la recibe la pantalla.
     *
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        return ['fecha' => $this->fechaMostrada()] + get_object_vars($this);
    }
}
