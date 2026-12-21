<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use RuntimeException;

/**
 * An income code that cannot be saved as sent; the message is shown to the
 * user as it is.
 */
final class InvalidIngreso extends RuntimeException
{
}
