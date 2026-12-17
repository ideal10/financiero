<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use DomainException;

/**
 * An identification that cannot be saved or annulled. The message is shown
 * to the user as it is, so it is in Spanish.
 */
final class InvalidIdentification extends DomainException
{
}
