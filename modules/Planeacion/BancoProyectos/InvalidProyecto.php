<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use RuntimeException;

/**
 * Un proyecto del banco que no se puede guardar o anular; el mensaje dice por qué.
 */
final class InvalidProyecto extends RuntimeException
{
}
