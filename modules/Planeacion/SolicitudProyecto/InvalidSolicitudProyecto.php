<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use RuntimeException;

/**
 * Una solicitud de proyecto que no se puede guardar o anular. Si el problema
 * es de un campo del formulario, `$campo` dice cuál.
 */
final class InvalidSolicitudProyecto extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
