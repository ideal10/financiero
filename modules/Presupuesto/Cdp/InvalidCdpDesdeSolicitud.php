<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use DomainException;

/**
 * A CDP that cannot be made from a request; the message is shown to staff.
 */
final class InvalidCdpDesdeSolicitud extends DomainException
{
}
