<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use RuntimeException;

/**
 * A payment withholding (retención de pago) that cannot be saved or whose
 * state cannot change; the message is shown to the user as it is.
 */
final class InvalidRetencionPago extends RuntimeException
{
}
