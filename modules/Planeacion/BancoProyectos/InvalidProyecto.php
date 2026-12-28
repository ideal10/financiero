<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use RuntimeException;

/**
 * Un proyecto del banco que no se puede guardar o anular; el mensaje dice por
 * qué. Si el problema es de un campo del formulario, `$campo` dice cuál.
 */
final class InvalidProyecto extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
