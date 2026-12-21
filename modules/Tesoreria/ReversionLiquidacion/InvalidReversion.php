<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use RuntimeException;

/**
 * A reversal that cannot be saved; the message is for the user.
 */
final class InvalidReversion extends RuntimeException
{
}
