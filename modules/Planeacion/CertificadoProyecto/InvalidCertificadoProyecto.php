<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use RuntimeException;

/**
 * Un certificado de proyecto que no se puede expedir, guardar o anular. Si el
 * problema es de un campo del formulario, `$campo` dice cuál.
 */
final class InvalidCertificadoProyecto extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
