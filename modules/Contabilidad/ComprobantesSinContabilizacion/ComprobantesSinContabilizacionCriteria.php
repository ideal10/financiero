<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesSinContabilizacion;

use InvalidArgumentException;

/**
 * What the Comprobantes sin contabilización report covers, as its screen asks
 * for it.
 */
final readonly class ComprobantesSinContabilizacionCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $voucherType  a `tipo_comprobante.codigo`, compared with the voucher's type as a number as the legacy SQL did; blank for every type
     * @param  bool  $zeroVouchers  the "Comprobantes en cero" check: vouchers with a zero line instead of vouchers with no lines
     * @param  bool  $excludesReceipt916  the legacy exclusion of the networks that include u657666394_alcaldiarosa: every type 5 voucher and every voucher numbered 916
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $voucherType = '',
        public bool $zeroVouchers = false,
        public bool $excludesReceipt916 = false,
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
        if ($voucherType !== '' && preg_match('/^\d+$/', $voucherType) !== 1) {
            throw new InvalidArgumentException("Not a voucher type code: {$voucherType}");
        }
    }
}
