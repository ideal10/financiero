<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadrados;

use InvalidArgumentException;

/**
 * What the Comprobantes Descuadrados report covers, as its screen asks for it.
 */
final readonly class ComprobantesDescuadradosCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $voucherType  a `tipo_comprobante.codigo`, matched with LIKE against the voucher's type as the legacy SQL did; blank for every type
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $voucherType = '',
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
