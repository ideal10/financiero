<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

use DomainException;

/**
 * A cash receipt that cannot be saved. The message is shown to the user as
 * it is, so it is in Spanish.
 */
final class InvalidCashReceipt extends DomainException
{
}
