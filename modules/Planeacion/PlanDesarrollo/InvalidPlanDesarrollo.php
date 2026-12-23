<?php

declare(strict_types=1);

namespace Modules\Planeacion\PlanDesarrollo;

use RuntimeException;

/**
 * Un plan de desarrollo que no se puede guardar. Si el problema es de un campo del
 * formulario, `$campo` dice cuál.
 */
final class InvalidPlanDesarrollo extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
