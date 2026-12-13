<?php

declare(strict_types=1);

namespace App\Accounting\ChartOfAccounts;

use DomainException;

/**
 * An account that cannot be created or updated. The message is shown to the
 * user as it is, so it is in Spanish.
 */
final class InvalidAccount extends DomainException
{
}
