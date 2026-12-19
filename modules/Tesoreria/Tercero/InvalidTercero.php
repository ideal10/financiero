<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use DomainException;

/**
 * A third party that cannot be saved. The message is shown to the user as
 * it is, so it is in Spanish.
 */
final class InvalidTercero extends DomainException
{
}
