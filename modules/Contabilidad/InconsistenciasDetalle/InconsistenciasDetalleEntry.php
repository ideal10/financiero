<?php

declare(strict_types=1);

namespace Modules\Contabilidad\InconsistenciasDetalle;

/**
 * One voucher of the Comprobantes sin cuenta contable or Comprobantes
 * anulados report, with the one line of it the legacy query returned:
 * whichever of its matching lines the database read first.
 *
 * concept is the voucher's concept for the vouchers without account and the
 * line's detail for the annulled ones, as each legacy screen showed it.
 * voucherCategory and voucherTypeCode are what the voucher screen opens the
 * voucher by (blank: it does not open); reflectPage is the legacy page that
 * reflects it again, blank when there was none.
 */
final readonly class InconsistenciasDetalleEntry
{
    public function __construct(
        public string $voucherTypeName,
        public string $voucherTypeCode,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $date,
        public string $concept,
        public string $account,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $debit,
        public float $credit,
        public string $reflectPage,
    ) {
    }

    /**
     * The row for the screen, each amount also as the legacy screen printed
     * it ("{key}_formato").
     *
     * @return array<string, string|float>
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
            'account' => $this->account,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'reflect_page' => $this->reflectPage,
            'debit_formato' => number_format($this->debit, 2),
            'credit_formato' => number_format($this->credit, 2),
        ];
    }
}
