<?php

declare(strict_types=1);

namespace Modules\Contabilidad\IntegridadComprobantes;

/**
 * One row of an Estado comprobantes integrity check: Cuentas no auxiliares,
 * Cuentas no existentes, Cabeceras repetidas or Comprobantes negativos.
 *
 * account is the line's account the check found (blank for the repeated
 * headers); concept is only shown by the repeated headers; debit and credit
 * only by the non-auxiliary accounts. voucherCategory and voucherTypeCode are
 * what the voucher screen opens the voucher by (blank: it does not open);
 * reflectPage is the legacy page that reflects it again, blank when there
 * was none.
 */
final readonly class IntegridadComprobantesEntry
{
    public function __construct(
        public string $voucherTypeName,
        public string $voucherTypeCode,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $date,
        public string $account = '',
        public string $concept = '',
        public float $debit = 0.0,
        public float $credit = 0.0,
        public string $reflectPage = '',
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
            'account' => $this->account,
            'concept' => $this->concept,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'reflect_page' => $this->reflectPage,
            'debit_formato' => number_format($this->debit, 2),
            'credit_formato' => number_format($this->credit, 2),
        ];
    }
}
