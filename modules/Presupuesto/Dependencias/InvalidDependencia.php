<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Dependencias;

use RuntimeException;

/**
 * Una dependencia que no se puede guardar. Si el problema es de un campo del
 * formulario, `$campo` dice cuál.
 */
final class InvalidDependencia extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
