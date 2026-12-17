<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * A voucher VoucherStore wrote: its key and its header's own row id
 * (`comprobante_cab.id_comp`), which some documents keep (e.g.
 * `tesoreciboscaja.id_comp`).
 */
final readonly class ComprobanteGuardado
{
    public function __construct(
        public ComprobanteKey $key,
        public int $headerId,
    ) {
    }
}
