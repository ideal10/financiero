<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use RuntimeException;

/**
 * Una legalización que no se puede guardar, cambiar o anular; el mensaje se
 * muestra tal cual al usuario.
 */
final class InvalidLegalizacionComision extends RuntimeException
{
}
