<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IndustriaComercio;

use DomainException;

/**
 * An ICA posting AMS sent cannot be booked as it is: a field is missing, a
 * line has no concept or no account, or the amounts do not add up. Nothing
 * was written; api/ica-tax-posting.php answers 422 with the message.
 */
final class ContabilizacionIcaRefused extends DomainException
{
}
