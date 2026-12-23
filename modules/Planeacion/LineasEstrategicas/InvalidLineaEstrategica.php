<?php

declare(strict_types=1);

namespace Modules\Planeacion\LineasEstrategicas;

use RuntimeException;

/**
 * Una línea estratégica que no se puede guardar. Si el problema es de un campo del
 * formulario, `$campo` dice cuál.
 */
final class InvalidLineaEstrategica extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
