<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use DomainException;

/**
 * An RP básico or an RP reversal that cannot be saved. The message is shown
 * to the user as it is, so it is in Spanish.
 */
final class InvalidRpBasico extends DomainException
{
}
