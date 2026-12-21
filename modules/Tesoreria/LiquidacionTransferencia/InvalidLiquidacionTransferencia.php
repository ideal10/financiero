<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use RuntimeException;

/**
 * A transfer settlement that cannot be saved, changed, annulled or reflected;
 * the message is for the user (Spanish).
 */
final class InvalidLiquidacionTransferencia extends RuntimeException
{
}
