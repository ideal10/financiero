<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use DomainException;

/**
 * A CDP request that cannot be saved, edited or annulled. The message is
 * shown to the user as it is, so it is in Spanish.
 */
final class InvalidSolicitudCdp extends DomainException
{
}
