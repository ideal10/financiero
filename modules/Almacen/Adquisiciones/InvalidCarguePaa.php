<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use DomainException;

/**
 * A procurement plan file that cannot be read, or lines that cannot be
 * saved; the message is shown to the user as it is.
 */
final class InvalidCarguePaa extends DomainException
{
}
