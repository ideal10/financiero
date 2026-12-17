<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesSinUtilizar;

/**
 * The numbers of one voucher type that no voucher uses, from 1 to the
 * highest number the type has, as the Comprobantes sin utilizar report lists
 * them under the type's name.
 */
final readonly class ComprobantesSinUtilizar
{
    /**
     * @param  list<int>  $numbers  ascending
     */
    public function __construct(
        public string $voucherTypeName,
        public array $numbers,
    ) {
    }

    /**
     * @return array{voucher_type_name: string, numbers: list<int>}
     */
    public function toArray(): array
    {
        return ['voucher_type_name' => $this->voucherTypeName, 'numbers' => $this->numbers];
    }
}
