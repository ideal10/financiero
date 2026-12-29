<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablesGenerales;

use RuntimeException;

/**
 * Unas variables generales que no se pueden guardar. Si el problema es de un
 * campo del formulario, `$campo` dice cuál.
 */
final class InvalidVariablesGenerales extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
