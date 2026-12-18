<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use RuntimeException;

/**
 * A bank note that cannot be saved, edited or annulled; the message is
 * shown to the user as it is.
 */
final class InvalidNotaBancaria extends RuntimeException
{
}
