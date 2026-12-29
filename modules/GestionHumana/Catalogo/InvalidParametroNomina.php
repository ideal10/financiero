<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Catalogo;

use RuntimeException;

/**
 * Una variable de pago, un parafiscal o unos parámetros que no se pueden guardar.
 * Si el problema es de un campo del formulario, `$campo` dice cuál.
 */
final class InvalidParametroNomina extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
