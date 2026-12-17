<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use DomainException;

/**
 * A goods and services settlement that cannot be saved. The message is shown
 * to the user as it is, so it is in Spanish.
 */
final class InvalidLiquidacion extends DomainException
{
}
