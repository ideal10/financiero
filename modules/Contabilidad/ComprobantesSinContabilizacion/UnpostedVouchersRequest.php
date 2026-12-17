<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesSinContabilizacion;

use Modules\Contabilidad\VoucherReportRequest;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The Comprobantes sin contabilización screen's filters as it posts them:
 * fecha and fecha2 (Y-m-d), tipocomprobante (a voucher type code, blank for
 * all) and compcero ('S' for "Comprobantes en cero"). A blank date takes the
 * legacy default: January 1 of this year for fecha and today for fecha2.
 */
final class UnpostedVouchersRequest
{
    /**
     * @param  array<string, mixed>  $input
     * @param  bool  $excludesReceipt916  whether the tenant's network includes u657666394_alcaldiarosa (see UnpostedVouchersCriteria)
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, bool $excludesReceipt916 = false, ?DateTimeImmutable $today = null): UnpostedVouchersCriteria
    {
        [$dateFrom, $dateTo] = VoucherReportRequest::dateRange($input, $today);
        $voucherType = VoucherReportRequest::voucherType($input);
        $zeroVouchers = trim(is_scalar($input['compcero'] ?? null) ? (string) $input['compcero'] : '') === 'S';

        return new UnpostedVouchersCriteria($dateFrom, $dateTo, $voucherType, $zeroVouchers, $excludesReceipt916);
    }
}
