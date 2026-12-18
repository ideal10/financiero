<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use DomainException;

/**
 * A CDP básico, a CDP reversal or a CDP edit that cannot be saved. The message is shown
 * to the user as it is, so it is in Spanish.
 */
final class InvalidCdpBasico extends DomainException
{
}
