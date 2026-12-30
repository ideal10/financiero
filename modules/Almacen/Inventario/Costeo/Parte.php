<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Costeo;

/**
 * Parte de lo que sale, a su costo, con la capa de la que viene si las hay.
 */
final readonly class Parte
{
    public function __construct(public int $cantidad, public int $costo, public ?int $capaId = null, public string $referencia = '')
    {
    }
}
