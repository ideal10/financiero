<?php

declare(strict_types=1);

namespace App\Accounting\BankReconciliation;

use DomainException;

/**
 * A bank reconciliation that cannot be closed, or a change refused because
 * its period is closed. The message is shown to the user as it is, so it is
 * in Spanish.
 */
final class ClosedReconciliation extends DomainException
{
}
