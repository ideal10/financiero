<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use DomainException;

/**
 * A voucher write VoucherStore refuses: a closed period, unbalanced lines, a
 * number already taken, a voucher that does not exist. The message is shown
 * to the user as it is, so it is in Spanish.
 */
final class InvalidComprobanteWrite extends DomainException
{
}
