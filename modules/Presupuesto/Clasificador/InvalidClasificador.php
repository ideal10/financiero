<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

use RuntimeException;

/**
 * Un clasificador que no se puede guardar o anular; el mensaje es
 * el que ve el usuario.
 */
final class InvalidClasificador extends RuntimeException
{
}
