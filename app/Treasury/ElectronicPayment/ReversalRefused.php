<?php

declare(strict_types=1);

namespace App\Treasury\ElectronicPayment;

use RuntimeException;

/**
 * An electronic payment cannot be reversed as its liquidation stands now.
 * Nothing was changed.
 */
final class ReversalRefused extends RuntimeException
{
}
