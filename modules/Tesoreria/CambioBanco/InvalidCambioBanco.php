<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use DomainException;

/**
 * A bank change that cannot be saved. The message is shown to the user as
 * it is, so it is in Spanish.
 */
final class InvalidCambioBanco extends DomainException
{
}
