<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoElectronico;

use RuntimeException;

/**
 * An electronic payment cannot be reversed as its liquidation stands now.
 * Nothing was changed.
 */
final class ReversalRefused extends RuntimeException
{
}
