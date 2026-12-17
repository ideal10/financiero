<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

use DomainException;

/**
 * Treasury settings that cannot be saved. The message is shown to the user
 * as it is, so it is in Spanish.
 */
final class InvalidParametrosTesoreria extends DomainException
{
}
