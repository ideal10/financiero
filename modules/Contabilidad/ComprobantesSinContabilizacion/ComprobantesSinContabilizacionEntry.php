<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesSinContabilizacion;

/**
 * One row of the Comprobantes sin contabilización report.
 *
 * voucherCategory and voucherTypeCode are what the voucher screen opens the
 * voucher by; a blank category means the row does not open it. reflectPage
 * is the legacy page that reflects the voucher again (opened with
 * ?consecutivo={number}); blank means the legacy screen had none and its
 * button did nothing.
 */
final readonly class ComprobantesSinContabilizacionEntry
{
    public function __construct(
        public string $voucherTypeName,
        public string $voucherTypeCode,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $date,
        public string $concept,
        public string $reflectPage,
    ) {
    }

    /**
     * @return array{voucher_type_name: string, voucher_type_code: string, voucher_category: string, voucher_number: string, date: string, concept: string, reflect_page: string}
     */
    public function toArray(): array
    {
        return [
            'voucher_type_name' => $this->voucherTypeName,
            'voucher_type_code' => $this->voucherTypeCode,
            'voucher_category' => $this->voucherCategory,
            'voucher_number' => $this->voucherNumber,
            'date' => $this->date,
            'concept' => $this->concept,
            'reflect_page' => $this->reflectPage,
        ];
    }
}
