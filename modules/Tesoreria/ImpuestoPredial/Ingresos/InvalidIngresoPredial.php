<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

use RuntimeException;

/**
 * A property tax income code whose state cannot change; the message is shown
 * to the user as it is.
 */
final class InvalidIngresoPredial extends RuntimeException
{
}
