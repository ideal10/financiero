<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroDestino;

use RuntimeException;

/**
 * Un destino que no se puede guardar. Si el problema es de un campo del
 * formulario, `$campo` dice cuál.
 */
final class InvalidDestino extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
