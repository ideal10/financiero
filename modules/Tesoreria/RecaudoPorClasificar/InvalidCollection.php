<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use DomainException;

/**
 * An unclassified collection that cannot be saved, annulled or identified.
 * The message is shown to the user as it is, so it is in Spanish.
 */
final class InvalidCollection extends DomainException
{
}
