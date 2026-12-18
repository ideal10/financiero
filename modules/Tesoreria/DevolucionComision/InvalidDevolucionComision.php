<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use RuntimeException;

/**
 * A commission refund that cannot be saved or annulled; the message is
 * shown to the user as it is.
 */
final class InvalidDevolucionComision extends RuntimeException
{
}
