<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use RuntimeException;

/**
 * Un superávit que no se puede guardar ni anular; el mensaje se le muestra al
 * usuario como está.
 */
final class InvalidSuperavit extends RuntimeException
{
}
