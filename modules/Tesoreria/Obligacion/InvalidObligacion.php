<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use RuntimeException;

/**
 * Una obligación que no se puede guardar, cambiar ni anular; el mensaje se
 * muestra como está.
 */
final class InvalidObligacion extends RuntimeException
{
}
