<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TotalesComprobantes;

/**
 * One voucher of the Comprobantes incompletos or Comprobantes completos
 * report.
 *
 * headerDebit and headerCredit are the voucher's stored totals; lineDebit
 * and lineCredit are the sums of its lines the report compared them with
 * (null when it had none to add). flagged is the legacy red mark of the
 * incomplete vouchers. voucherCategory and voucherTypeCode are what the
 * voucher screen opens the voucher by (blank: it does not open); reflectPage
 * is the legacy page that reflects it again, blank when there was none.
 */
final readonly class ComprobanteTotalsEntry
{
    public function __construct(
        public string $voucherTypeName,
        public string $voucherTypeCode,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $date,
        public string $concept,
        public float $headerDebit,
        public float $headerCredit,
        public ?float $lineDebit,
        public ?float $lineCredit,
        public bool $flagged,
        public string $reflectPage,
    ) {
    }

    /**
     * The row for the screen; each amount also comes as the legacy screen
     * printed it ("{key}_formato", a missing sum as 0.00).
     *
     * @return array<string, string|float|bool|null>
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
            'header_debit' => $this->headerDebit,
            'header_credit' => $this->headerCredit,
            'line_debit' => $this->lineDebit,
            'line_credit' => $this->lineCredit,
            'flagged' => $this->flagged,
            'reflect_page' => $this->reflectPage,
            'header_debit_formato' => number_format($this->headerDebit, 2),
            'header_credit_formato' => number_format($this->headerCredit, 2),
            'line_debit_formato' => number_format($this->lineDebit ?? 0.0, 2),
            'line_credit_formato' => number_format($this->lineCredit ?? 0.0, 2),
        ];
    }
}
