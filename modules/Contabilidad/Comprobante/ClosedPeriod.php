<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * A voucher write refused because a date it touches is closed to whoever
 * makes it (WriteGuard).
 */
final class ClosedPeriod extends InvalidComprobanteWrite
{
}
