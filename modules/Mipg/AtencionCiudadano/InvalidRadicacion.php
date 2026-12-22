<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use RuntimeException;

/**
 * A filing that cannot be saved, edited or annulled; the message is shown
 * to the user as it is.
 */
final class InvalidRadicacion extends RuntimeException
{
}
