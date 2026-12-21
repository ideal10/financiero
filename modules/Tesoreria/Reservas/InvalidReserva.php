<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use RuntimeException;

/**
 * A reserve collection (recaudo de reservas) that cannot be saved, edited or
 * annulled; the message is shown to the user as it is.
 */
final class InvalidReserva extends RuntimeException
{
}
