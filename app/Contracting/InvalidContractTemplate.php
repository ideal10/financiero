<?php

declare(strict_types=1);

namespace App\Contracting;

use InvalidArgumentException;

/**
 * An uploaded contract template was refused; the message is shown to staff
 * as is.
 */
final class InvalidContractTemplate extends InvalidArgumentException
{
}
