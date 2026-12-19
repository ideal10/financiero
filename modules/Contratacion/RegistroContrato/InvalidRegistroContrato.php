<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use DomainException;

/**
 * A contract registration that cannot be saved, edited or annulled, or a
 * file that cannot be attached to it. The message is shown to the user as
 * it is, so it is in Spanish.
 */
final class InvalidRegistroContrato extends DomainException
{
}
