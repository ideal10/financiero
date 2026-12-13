<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

/**
 * A voucher VoucherStore wrote: its key and its header's own row id
 * (`comprobante_cab.id_comp`), which some documents keep (e.g.
 * `tesoreciboscaja.id_comp`).
 */
final readonly class StoredVoucher
{
    public function __construct(
        public VoucherKey $key,
        public int $headerId,
    ) {
    }
}
