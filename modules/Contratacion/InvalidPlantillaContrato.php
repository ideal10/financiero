<?php

declare(strict_types=1);

namespace Modules\Contratacion;

use InvalidArgumentException;

/**
 * An uploaded contract template was refused; the message is shown to staff
 * as is.
 */
final class InvalidPlantillaContrato extends InvalidArgumentException
{
}
