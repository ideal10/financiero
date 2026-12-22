<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeccionesPresupuestales;

use RuntimeException;

/**
 * Una sección presupuestal que no se puede guardar. Si el problema es de un
 * campo del formulario, `$campo` dice cuál.
 */
final class InvalidSeccionPresupuestal extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
