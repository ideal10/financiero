<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena;

use DomainException;

/**
 * Exogenous information settings that cannot be saved as they came, or a
 * report that cannot be asked for; the message is shown to the user as is.
 */
final class InvalidExogena extends DomainException
{
}
