<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use DomainException;

/**
 * An agreement that cannot be made, or whose AMS account statement cannot be
 * used. The message is shown to the user as it is, so it is in Spanish.
 */
final class InvalidAcuerdo extends DomainException
{
}
